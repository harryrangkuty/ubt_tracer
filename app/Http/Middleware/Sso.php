<?php

namespace App\Http\Middleware;

use App\Models\MasterData\Alumni;
use App\Models\MasterData\StudyProgram;
use App\Models\Unit;
use App\Models\User;
use App\Services\UnitSyncService;
use Carbon\Carbon;
use Closure;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Http;

class Sso
{
    /**
     * Autentikasi lewat SSO SI-DARA (cookie si-dara-token -> {SIDARA_URL}/api/me).
     * Pola sama dengan SIA: tidak ada halaman login, tombol masuk mengarah ke SSO SI-DARA.
     * Panel pengelola hanya untuk akun yang didaftarkan admin; akun alumni masuk ke portal alumni.
     */
    public function handle($request, Closure $next)
    {
        $login = self::setLogin();

        if (! $login) {
            Auth::logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();
            setcookie('si-dara-token', '', time() - 3600, '/', config('setting.domain'));

            if ($request->expectsJson()) {
                return response()->json(['message' => 'Sesi berakhir, silakan login kembali.'], 401);
            }

            return redirect('/');
        }

        // Panel pengelola hanya untuk akun yang DIDAFTARKAN admin (pola SIA)
        $user = User::where('sso_id', $login->payload->id)->first();

        // akun alumni (role alumni saja) tidak masuk panel pengelola
        if (! $user || ! $user->canAccessPanel()) {
            Auth::logout();

            // akun alumni diarahkan ke portal alumni
            if ($alumni = self::findAlumni($login->payload)) {
                self::loginAlumni($alumni);

                return $request->expectsJson()
                    ? response()->json(['message' => 'Akun alumni tidak memiliki akses panel pengelola.'], 403)
                    : redirect()->route('portal.home');
            }

            if ($request->expectsJson()) {
                return response()->json(['message' => 'Akun Anda belum terdaftar di sistem Tracer Study.'], 403);
            }

            return redirect('/')->with('error', 'Akun SI-DARA Anda belum terdaftar di sistem Tracer Study. Hubungi admin tracer study.');
        }

        $dirty = false;
        if (($login->payload->photo ?? null) && $user->photo !== $login->payload->photo) {
            $user->photo = $login->payload->photo;
            $dirty = true;
        }
        if ($user->name !== $login->payload->name) {
            $user->name = $login->payload->name;
            $dirty = true;
        }
        $unitId = $login->payload->unit_id ?? null;
        if ($unitId && (string) $user->unit_id !== (string) $unitId) {
            $user->unit_id = $unitId;
            $dirty = true;
        }
        if ($dirty) {
            $user->save();
        }

        Auth::login($user);

        return $next($request);
    }

    public static function setLogin()
    {
        $token = $_COOKIE['si-dara-token'] ?? null;

        if (! $token) {
            return false;
        }

        try {
            $response = Http::withToken($token)
                ->withoutVerifying()
                ->timeout(15)
                ->get(config('services.sidara.url') . '/api/me');

            if ($response->successful() && $response->json()) {
                return (object) [
                    'success' => true,
                    'payload' => $response->object(),
                ];
            }

            setcookie('si-dara-token', '', time() - 3600, '/', config('setting.domain'));

            return false;
        } catch (\Exception $e) {
            logger('SSO login error: ' . $e->getMessage());
        }

        return false;
    }

    public static function getLoginLink()
    {
        $baseUrl = config('services.sidara.url') . '/sso/login';

        $state = bin2hex(random_bytes(16));
        session(['sso_state' => $state]);

        $params = [
            'redirect_uri' => url('/'),
            'state' => $state,
        ];

        return $baseUrl . '?' . http_build_query($params);
    }

    /**
     * Apakah akun SSO ini alumni? Alumni = tipe akun SI-DARA alumni (SSO_ALUMNI_TYPES, default 4)
     * atau NIM-nya (identifier) sudah ada di data alumni tracer.
     * Bila tipe alumni tetapi belum ada di data alumni, dibuat otomatis dari /api/me:
     * prodi dari unit_id (unit SI-DARA yang tertaut ke Program Studi), biodata dari profile.
     */
    public static function findAlumni($payload): ?Alumni
    {
        $nim = trim((string) ($payload->identifier ?? ''));
        if ($nim === '') {
            return null;
        }

        $ssoId = $payload->id ?? null;
        $alumni = ($ssoId ? Alumni::where('sso_id', $ssoId)->first() : null) ?? Alumni::where('nim', $nim)->first();
        if ($alumni) {
            self::syncFromSso($alumni, $payload);
            self::fillMissingFromSso($alumni, $payload);
            self::linkUser($alumni, $payload);

            return $alumni;
        }

        $types = array_map('trim', explode(',', (string) config('setting.sso_alumni_types', '4')));
        if (! in_array((string) ($payload->type ?? ''), $types, true)) {
            return null;
        }

        $alumni = self::createAlumniFromSso($payload);
        if ($alumni) {
            self::linkUser($alumni, $payload);
        }

        return $alumni;
    }

    /**
     * Akun SSO alumni juga dicatat di tabel users (seperti SIA): sso_id, NIM, nama, email, foto, unit.
     * Role "alumni" hanya membuka portal alumni. Data tracer (prodi, tahun lulus, jawaban) tetap di tabel alumni,
     * ditautkan lewat alumni.user_id.
     */
    public static function linkUser(Alumni $alumni, $payload): ?User
    {
        if (! ($payload->id ?? null)) {
            return null;
        }

        try {
            $user = User::firstOrNew(['sso_id' => $payload->id]);
            $user->identifier = $payload->identifier ?? $alumni->nim;
            $user->name = $payload->name ?? $alumni->name;
            $user->email = ($payload->email ?? null) ?: $user->email;
            $user->unit_id = $payload->unit_id ?? $user->unit_id;
            $user->type = $payload->type ?? $user->type;
            if ($payload->photo ?? null) {
                $user->photo = $payload->photo;
            }
            $user->save();

            if ($user->roles()->doesntExist()) {
                $user->assignRole('alumni');
            }
            if (! $user->active_role_id) {
                $user->active_role_id = $user->roles()->value('id');
                $user->saveQuietly();
            }

            if ((int) $alumni->user_id !== (int) $user->id) {
                $alumni->user_id = $user->id;
                $alumni->saveQuietly();
            }

            return $user;
        } catch (\Throwable $e) {
            logger('Gagal mencatat akun alumni di users: ' . $e->getMessage());

            return null;
        }
    }

    /** Cari prodi alumni: unit_id SI-DARA -> study_programs.unit_id, lalu cadangan kode/nama prodi di profile. */
    public static function resolveStudyProgram($payload): ?StudyProgram
    {
        $unitId = $payload->unit_id ?? ($payload->unit->id ?? null);

        if ($unitId) {
            $prodi = StudyProgram::where('unit_id', $unitId)->first();
            if (! $prodi) {
                // unit baru di SI-DARA yang belum tersinkron
                app(UnitSyncService::class)->syncIfUnknown($unitId);
                $prodi = StudyProgram::where('unit_id', $unitId)->first();
            }
            if ($prodi) {
                return $prodi;
            }

            $unitName = $payload->unit->name ?? Unit::withTrashed()->find($unitId)?->name;
            if ($unitName && ($prodi = StudyProgram::where('name', $unitName)->first())) {
                return $prodi;
            }
        }

        $profile = (array) ($payload->profile ?? []);
        $code = self::pick($profile, $payload, ['kode_prodi', 'prodi_code', 'study_program_code', 'kode_program_studi', 'kdpst']);
        if ($code && ($prodi = StudyProgram::where('code', $code)->orWhere('dikti_code', $code)->first())) {
            return $prodi;
        }

        $name = self::pick($profile, $payload, ['prodi', 'program_studi', 'study_program', 'nama_prodi']);

        return $name ? StudyProgram::where('name', $name)->first() : null;
    }

    protected static function createAlumniFromSso($payload): ?Alumni
    {
        $prodi = self::resolveStudyProgram($payload);
        if (! $prodi) {
            logger('SSO alumni: unit/prodi tidak dikenali (unit_id ' . ($payload->unit_id ?? '-') . '), NIM ' . ($payload->identifier ?? '-'));

            return null;
        }

        $profile = (array) ($payload->profile ?? []);
        $year = (int) (self::pick($profile, $payload, ['tahun_lulus', 'graduation_year', 'lulus']) ?: 0);
        $entry = (int) (self::pick($profile, $payload, ['angkatan', 'tahun_masuk']) ?: 0);

        // /api/me tidak memuat tahun lulus: perkirakan dari angkatan + masa studi normal prodi (maks. tahun berjalan)
        $estimated = false;
        if (! $year && $entry) {
            $year = min((int) now()->year, $entry + (int) ceil(($prodi->normal_semesters ?: 8) / 2));
            $estimated = true;
        }

        return Alumni::create(array_merge(self::biodata($payload), [
            'sso_id' => $payload->id ?? null,
            'photo' => ($payload->photo ?? null) ?: null,
            'study_program_id' => $prodi->id,
            'nim' => trim((string) $payload->identifier),
            'name' => $payload->name,
            'entry_year' => $entry ?: null,
            'graduation_year' => $year ?: null,
            'notes' => 'Dibuat otomatis dari login SSO SI-DARA'
                . ($estimated ? '. Tahun lulus perkiraan dari angkatan, periksa dengan data SIAKAD.' : ($year ? '' : '. Tahun lulus belum ada, lengkapi dari data SIAKAD.')),
        ]));
    }

    /** Setiap login: perbarui id akun SI-DARA dan foto (seperti users.photo) */
    protected static function syncFromSso(Alumni $alumni, $payload): void
    {
        if (($payload->id ?? null) && (string) $alumni->sso_id !== (string) $payload->id) {
            $alumni->sso_id = $payload->id;
        }
        if (($payload->photo ?? null) && $alumni->photo !== $payload->photo) {
            $alumni->photo = $payload->photo;
        }
    }

    /** Lengkapi kolom alumni yang masih kosong dengan data SI-DARA (tidak menimpa data yang sudah ada). */
    protected static function fillMissingFromSso(Alumni $alumni, $payload): void
    {
        $profile = (array) ($payload->profile ?? []);
        $data = self::biodata($payload);
        $data['entry_year'] = (int) (self::pick($profile, $payload, ['angkatan', 'tahun_masuk']) ?: 0) ?: null;

        foreach ($data as $key => $value) {
            if ($value !== null && $value !== '' && blank($alumni->{$key})) {
                $alumni->{$key} = $value;
            }
        }

        if ($alumni->isDirty()) {
            $alumni->saveQuietly();
        }
    }

    /** Biodata dari /api/me (profile: gender, birth_date, birth_place, nik, npwp, street, village, district, city, province) */
    protected static function biodata($payload): array
    {
        $profile = (array) ($payload->profile ?? []);
        $p = fn (array $keys) => self::pick($profile, $payload, $keys);

        $gender = strtoupper(substr((string) $p(['gender', 'jenis_kelamin', 'sex']), 0, 1));
        $gender = in_array($gender, ['L', 'M', '1'], true) ? 'L' : (in_array($gender, ['P', 'F', 'W', '2'], true) ? 'P' : null);

        $birthDate = null;
        if ($raw = $p(['birth_date', 'tanggal_lahir'])) {
            try {
                $birthDate = Carbon::parse($raw)->toDateString();
            } catch (\Throwable $e) {
                $birthDate = null;
            }
        }

        $address = collect([$p(['street', 'alamat']), $p(['village', 'kelurahan']), $p(['district', 'kecamatan'])])->filter()->implode(', ');

        return [
            'nik' => ($v = $p(['nik'])) ? mb_substr($v, 0, 20) : null,
            'npwp' => ($v = $p(['npwp'])) ? mb_substr($v, 0, 30) : null,
            'gender' => $gender,
            'birth_place' => $p(['birth_place', 'tempat_lahir']),
            'birth_date' => $birthDate,
            'email' => ($payload->email ?? null) ?: null,
            'phone' => $p(['phone', 'no_hp', 'hp', 'telepon']),
            'address' => $address ?: null,
            'city' => $p(['city', 'kota']),
            'province' => $p(['province', 'provinsi']),
        ];
    }

    protected static function pick(array $profile, $payload, array $keys): ?string
    {
        foreach ($keys as $k) {
            $v = $profile[$k] ?? ($payload->{$k} ?? null);
            if (is_scalar($v) && trim((string) $v) !== '') {
                return trim((string) $v);
            }
        }

        return null;
    }

    /** Masuk ke portal alumni (sesi terpisah dari user admin) */
    public static function loginAlumni(Alumni $alumni): void
    {
        session()->regenerate();
        session(['alumni_id' => $alumni->id]);
        $alumni->last_login_at = now();
        $alumni->saveQuietly();
    }
}
