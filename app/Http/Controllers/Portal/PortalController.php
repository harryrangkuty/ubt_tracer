<?php

namespace App\Http\Controllers\Portal;

use App\Http\Controllers\Controller;
use App\Http\Middleware\Sso;
use App\Models\MasterData\Alumni;
use App\Models\Portal\JobVacancy;
use App\Models\Tracer\Invitation;
use App\Models\Tracer\Response;
use App\Models\Tracer\TracerPeriod;
use App\Services\TracerAnalyticsService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;

/**
 * Portal publik & portal alumni.
 */
class PortalController extends Controller
{
    public function __construct()
    {
        date_default_timezone_set('Asia/Jakarta');
    }

    /** Halaman depan (landing) */
    public function landing()
    {
        $stats = Cache::remember('portal-landing-stats', 600, function () {
            $f = TracerAnalyticsService::filters([]);
            $o = TracerAnalyticsService::overview($f);

            return [
                'alumni' => Alumni::count(),
                'responses' => $o['kpi']['submitted'],
                'employed_rate' => $o['kpi']['employed_rate'],
                'avg_waiting' => $o['kpi']['avg_waiting'],
                'field_match_rate' => $o['kpi']['field_match_rate'],
            ];
        });

        $periods = TracerPeriod::running()->orderBy('end_date')->get(['id', 'name', 'stage', 'end_date', 'graduation_year_from', 'graduation_year_to']);
        $title = 'Beranda';
        $constant = [
            'stats' => $stats,
            'periods' => $periods,
            'headline' => setting('portal_headline', 'Jejak Langkahmu, Kebanggaan Almamater'),
            'tagline' => setting('portal_tagline'),
            'institution' => setting('institution_name'),
            'contact_email' => setting('contact_email'),
            'contact_whatsapp' => setting('contact_whatsapp'),
            'vacancies' => JobVacancy::open()->latest()->limit(3)->get(['id', 'title', 'company_name', 'location', 'employment_type', 'deadline']),
        ];

        $vue = "<portal-landing-page :constant='" . e(json_encode($constant)) . "' />";

        return view('layouts.portal', compact('vue', 'title'));
    }

    /** Tautan undangan unik: /survei/{token} */
    public function invitation(string $token)
    {
        $inv = Invitation::where('token', $token)->where('target', 'alumni')->with('period')->first();

        if (! $inv || ! $inv->alumni_id) {
            return redirect('/')->with('error', 'Tautan undangan tidak valid atau sudah kedaluwarsa.');
        }

        if (! $inv->opened_at) {
            $inv->opened_at = now();
        }
        if (in_array($inv->status, ['pending', 'sent', 'failed'])) {
            $inv->status = 'opened';
        }
        $inv->save();

        Sso::loginAlumni(Alumni::findOrFail($inv->alumni_id));

        return redirect()->route('portal.survey', ['period' => $inv->tracer_period_id]);
    }

    /** Keluar portal alumni: ikut keluar dari SSO SI-DARA (agar tidak otomatis masuk lagi) */
    public function logout()
    {
        session()->forget(['alumni_id']);
        session()->regenerate();

        if (! ($_COOKIE['si-dara-token'] ?? null)) {
            return redirect('/');
        }

        return redirect()->away(config('services.sidara.url') . '/sso/logout?redirect_uri=' . urlencode(url('/')));
    }

    // ======================== BERANDA ALUMNI ========================

    public function home(Request $request)
    {
        $title = 'Portal Alumni';
        $vue = "<portal-home-page :title='" . json_encode($title) . "' />";

        return view('layouts.portal', compact('vue', 'title'));
    }

    public function read(Request $request)
    {
        /** @var Alumni $alumni */
        $alumni = $request->attributes->get('alumni');

        if ($request->req === 'home') {
            $responses = Response::where('alumni_id', $alumni->id)->where('target', 'alumni')
                ->with('period:id,name,stage,end_date')
                ->get(['id', 'tracer_period_id', 'status', 'progress', 'submitted_at', 'updated_at']);

            $periods = TracerPeriod::running()->where('stage', '!=', 'user_survey')->orderBy('end_date')->get()
                ->filter(function ($p) use ($alumni) {
                    $invited = Invitation::where('tracer_period_id', $p->id)->where('alumni_id', $alumni->id)->exists();

                    return $invited || ($p->allow_public_access && $p->coversGraduationYear($alumni->graduation_year));
                })
                ->map(function ($p) use ($responses) {
                    $r = $responses->firstWhere('tracer_period_id', $p->id);

                    return [
                        'id' => $p->id,
                        'name' => $p->name,
                        'stage_label' => $p->stage_label,
                        'end_date' => $p->end_date?->toDateString(),
                        'days_left' => now()->startOfDay()->diffInDays($p->end_date, false),
                        'status' => $r?->status ?? 'belum',
                        'progress' => $r?->progress ?? 0,
                    ];
                })->values();

            return response()->json([
                'alumni' => $alumni->only(['id', 'nim', 'name', 'gender', 'email', 'phone', 'city', 'province', 'graduation_year', 'gpa', 'employment_status', 'current_company', 'current_position', 'linkedin', 'birth_date', 'photo']) + [
                    'prodi' => $alumni->studyProgram?->full_name,
                    'faculty' => $alumni->studyProgram?->faculty?->name,
                ],
                'periods' => $periods,
                'history' => $responses->where('status', 'submitted')->values()->map(fn ($r) => [
                    'id' => $r->id,
                    'period' => $r->period?->name,
                    'submitted_at' => $r->submitted_at?->toDateTimeString(),
                ]),
                'vacancies' => JobVacancy::open()->latest()->limit(12)->get(),
                'contact_email' => setting('contact_email'),
                'contact_whatsapp' => setting('contact_whatsapp'),
            ]);
        }

        abort(404);
    }

    public function write(Request $request)
    {
        /** @var Alumni $alumni */
        $alumni = $request->attributes->get('alumni');

        if ($request->req === 'profile') {
            $this->validate($request, [
                'email' => 'nullable|email|max:150',
                'phone' => 'nullable|string|max:30',
                'city' => 'nullable|string|max:150',
                'province' => 'nullable|string|max:150',
                'linkedin' => 'nullable|string|max:255',
            ], [
                'email.email' => 'Format email tidak valid.',
            ]);

            $alumni->fill($request->only(['email', 'phone', 'city', 'province', 'linkedin']));
            $alumni->saveQuietly();

            return response()->json(true);
        }

        abort(404);
    }
}
