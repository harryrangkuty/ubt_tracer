<?php

namespace App\Http\Controllers\MasterData;

use App\Exports\ArrayExport;
use App\Http\Controllers\AuthController;
use App\Imports\AlumniImport;
use App\Models\MasterData\Alumni;
use App\Models\MasterData\Faculty;
use App\Models\MasterData\StudyProgram;
use App\Models\Tracer\Invitation;
use App\Models\Tracer\Response;
use App\Services\AlumniSyncService;
use App\Services\TracerAnalyticsService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Maatwebsite\Excel\Facades\Excel;

class AlumniController extends AuthController
{
    public function __invoke(Request $request)
    {
        $title = 'Data Alumni';
        $scoped = $request->user()->scopedStudyProgramIds();
        $constant = [
            'faculties' => Faculty::orderBy('name')->get(['id', 'code', 'name']),
            'prodis' => StudyProgram::when($scoped !== null, fn ($q) => $q->whereIn('id', $scoped ?: [0]))->orderBy('name')->get(['id', 'faculty_id', 'code', 'name', 'level']),
            'years' => Alumni::query()->whereNotNull('graduation_year')->distinct()->orderByDesc('graduation_year')->pluck('graduation_year'),
            'employment' => TracerAnalyticsService::EMPLOYMENT_LABELS,
            'urls' => [
                'excel' => route('alumni.excel', [], false),
                'template' => route('alumni.template', [], false),
            ],
        ];
        $vue = "<alumni-page :title='" . json_encode($title) . "' :constant='" . e(json_encode($constant)) . "' />";

        return response()->view('layouts.antd', compact('vue', 'title'));
    }

    protected function query(Request $request)
    {
        $scoped = $request->user()->scopedStudyProgramIds();

        return Alumni::query()
            ->with(['studyProgram:id,faculty_id,code,name,level', 'studyProgram.faculty:id,code'])
            ->when($scoped !== null, fn ($q) => $q->whereIn('study_program_id', $scoped ?: [0]))
            ->when($request->faculty_id, fn ($q) => $q->whereHas('studyProgram', fn ($s) => $s->where('faculty_id', $request->faculty_id)))
            ->when($request->study_program_id, fn ($q) => $q->where('study_program_id', $request->study_program_id))
            ->when($request->graduation_year === 'kosong', fn ($q) => $q->whereNull('graduation_year'))
            ->when($request->graduation_year && $request->graduation_year !== 'kosong', fn ($q) => $q->where('graduation_year', $request->graduation_year))
            ->when($request->employment_status, fn ($q) => $q->where('employment_status', $request->employment_status))
            ->when($request->responded === 'ya', fn ($q) => $q->whereNotNull('last_responded_at'))
            ->when($request->responded === 'tidak', fn ($q) => $q->whereNull('last_responded_at'))
            ->when($request->search, fn ($q) => $q->where(fn ($w) => $w
                ->where('name', 'like', "%{$request->search}%")
                ->orWhere('nim', 'like', "%{$request->search}%")
                ->orWhere('email', 'like', "%{$request->search}%")
                ->orWhere('current_company', 'like', "%{$request->search}%")));
    }

    public function read(Request $request)
    {
        if ($request->req === 'table') {
            $sortField = in_array($request->sort_field, ['nim', 'name', 'graduation_year', 'gpa', 'last_responded_at']) ? $request->sort_field : 'id';
            $sortOrder = $request->sort_order === 'ascend' ? 'asc' : 'desc';

            $data = $this->query($request)->orderBy($sortField, $sortOrder)->paginate($this->per_page());

            return response()->json(['models' => $data]);
        }

        if ($request->req === 'detail') {
            $alumni = Alumni::with(['studyProgram.faculty', 'creator', 'updater'])->findOrFail($request->id);
            $responses = Response::where('alumni_id', $alumni->id)->where('target', 'alumni')
                ->with('period:id,name,stage')->latest('id')->get();
            $invitations = Invitation::where('alumni_id', $alumni->id)->with('period:id,name')->latest('id')->get();
            $employerResponses = Response::where('alumni_id', $alumni->id)->where('target', 'employer')
                ->where('status', 'submitted')->with('employer:id,company_name,contact_name')->get(['id', 'employer_id', 'employer_score', 'submitted_at']);

            return response()->json([
                'model' => $alumni,
                'responses' => $responses,
                'invitations' => $invitations,
                'employer_responses' => $employerResponses,
            ]);
        }

        if ($request->req === 'search') {
            return response()->json(
                $this->query($request)->limit(20)->get(['id', 'nim', 'name', 'study_program_id', 'graduation_year'])
            );
        }

        abort(404);
    }

    public function write(Request $request)
    {
        // Tarik semua alumni (type 4) dari SI-DARA / sinkronkan alumni yang sudah ada (pola SIAKAD)
        if (in_array($request->req, ['sync-all', 'sync'], true)) {
            $user = $request->user();
            if (! ($user->hasRole('superadmin') || $user->can('alumni.create') || $user->can('alumni.update'))) {
                return response()->json(['success' => false, 'message' => 'Anda tidak memiliki izin untuk sinkronisasi alumni.'], 403);
            }

            $token = $_COOKIE['si-dara-token'] ?? null;
            if (! $token) {
                return response()->json(['success' => false, 'message' => 'Sesi SI-DARA tidak ditemukan, silakan login ulang.'], 401);
            }

            $create = $request->req === 'sync-all';
            $service = app(AlumniSyncService::class);

            try {
                $stat = $service->process($service->fetchAlumni($token), $create);
            } catch (\Throwable $e) {
                return response()->json(['success' => false, 'message' => $e->getMessage()], 500);
            }

            $ok = $stat['total'] === 0 || $stat['errors'] < $stat['total'];

            return response()->json(['success' => $ok, 'message' => AlumniSyncService::summary($stat, $create), 'stat' => $stat]);
        }

        if ($request->req === 'write') {
            $this->validate($request, [
                'study_program_id' => 'required|exists:study_programs,id',
                'nim' => 'required|string|max:30|unique:alumni,nim,' . ($request->id ?? 'NULL') . ',id,deleted_at,NULL',
                'name' => 'required|string|max:255',
                'gender' => 'nullable|in:L,P',
                'birth_date' => 'nullable|date',
                'email' => 'nullable|email|max:150',
                'phone' => 'nullable|string|max:30',
                'graduation_year' => 'required|integer|min:1980|max:2100',
                'graduation_date' => 'nullable|date',
                'entry_year' => 'nullable|integer|min:1980|max:2100',
                'gpa' => 'nullable|numeric|min:0|max:4',
            ], [
                'study_program_id.required' => 'Program studi wajib dipilih.',
                'nim.required' => 'NIM wajib diisi.',
                'nim.unique' => 'NIM sudah terdaftar.',
                'name.required' => 'Nama alumni wajib diisi.',
                'graduation_year.required' => 'Tahun lulus wajib diisi.',
                'email.email' => 'Format email tidak valid.',
                'gpa.max' => 'IPK maksimal 4.00.',
            ]);

            $data = Alumni::find($request->id) ?? new Alumni;
            $data->fill($request->only([
                'study_program_id', 'nim', 'nik', 'npwp', 'name', 'gender', 'birth_place', 'birth_date', 'email', 'phone',
                'address', 'city', 'province', 'nationality', 'entry_year', 'graduation_date', 'graduation_year',
                'graduation_period', 'gpa', 'study_semesters', 'thesis_title', 'linkedin', 'is_contactable', 'notes',
            ]));

            DB::transaction(fn () => $data->save());

            return response()->json(true);
        }

        if ($request->req === 'delete') {
            $data = Alumni::find($request->id);
            if (! $data) {
                return response()->json(['message' => 'Data tidak ditemukan'], 404);
            }
            $data->delete();

            return response()->json(true);
        }

        if ($request->req === 'import') {
            $this->validate($request, [
                'file' => 'required|file|mimes:xlsx,xls,csv|max:10240',
            ], [
                'file.required' => 'File Excel wajib diunggah.',
                'file.mimes' => 'Format file harus xlsx, xls, atau csv.',
            ]);

            $import = new AlumniImport();
            DB::transaction(fn () => Excel::import($import, $request->file('file')));

            return response()->json([
                'created' => $import->created,
                'updated' => $import->updated,
                'errors' => array_slice($import->errors, 0, 50),
            ]);
        }

        abort(404);
    }

    public function excel(Request $request)
    {
        $rows = $this->query($request)->orderBy('graduation_year')->orderBy('nim')->get()->map(fn ($a) => [
            $a->nim, $a->name, $a->gender, $a->studyProgram?->full_name, $a->studyProgram?->faculty?->code, $a->entry_year,
            $a->graduation_year, $a->gpa, $a->email, $a->phone, $a->city, $a->province,
            TracerAnalyticsService::EMPLOYMENT_LABELS[$a->employment_status] ?? '', $a->current_company, $a->current_position,
            $a->last_responded_at?->format('Y-m-d H:i'),
        ])->all();

        return Excel::download(new ArrayExport([
            'NIM', 'Nama', 'L/P', 'Program Studi', 'Fakultas', 'Tahun Masuk', 'Tahun Lulus', 'IPK', 'Email', 'No. HP', 'Kota',
            'Provinsi', 'Status Kerja', 'Instansi', 'Jabatan', 'Terakhir Mengisi',
        ], $rows, 'Alumni'), 'data-alumni-' . now()->format('Ymd-His') . '.xlsx');
    }

    public function template()
    {
        $example = StudyProgram::value('code') ?? 'KEP';

        return Excel::download(new ArrayExport([
            'nim', 'nama', 'kode_prodi', 'jenis_kelamin', 'tempat_lahir', 'tanggal_lahir', 'email', 'no_hp', 'kota', 'provinsi',
            'tahun_masuk', 'tanggal_lulus', 'tahun_lulus', 'ipk', 'nik', 'judul_skripsi',
        ], [[
            '2101010001', 'Contoh Nama Alumni', $example, 'P', 'Medan', '2000-05-17', 'alumni@email.com', '081234567890',
            'Kota Medan', 'Sumatera Utara', 2019, '2023-08-20', 2023, '3.56', '', '',
        ]], 'Template'), 'template-import-alumni.xlsx');
    }
}
