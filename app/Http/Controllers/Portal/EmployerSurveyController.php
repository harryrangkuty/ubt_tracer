<?php

namespace App\Http\Controllers\Portal;

use App\Http\Controllers\Controller;
use App\Models\MasterData\Alumni;
use App\Models\MasterData\Employer;
use App\Models\Tracer\Invitation;
use App\Models\Tracer\Response;
use App\Models\Tracer\TracerPeriod;
use App\Services\ResponseService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/**
 * Survei Kepuasan Pengguna Lulusan.
 * - Dengan token undangan: /pengguna-lulusan/{token}
 * - Tanpa token (formulir umum): /pengguna-lulusan/umum
 */
class EmployerSurveyController extends Controller
{
    public function __construct()
    {
        date_default_timezone_set('Asia/Jakarta');
    }

    protected function resolve(string $token): array
    {
        if ($token === 'umum') {
            $period = TracerPeriod::running()->where('stage', 'user_survey')->where('allow_public_access', true)
                ->with('questionnaire')->orderBy('end_date')->first();
            abort_unless($period, 404, 'Belum ada periode survei pengguna lulusan yang dibuka.');

            return [$period, null];
        }

        $inv = Invitation::where('token', $token)->where('target', 'employer')
            ->with(['period.questionnaire', 'alumni.studyProgram', 'employer'])->first();
        abort_unless($inv, 404, 'Tautan survei tidak valid.');

        return [$inv->period, $inv];
    }

    public function __invoke(string $token)
    {
        [$period, $inv] = $this->resolve($token);

        if ($inv && ! $inv->opened_at) {
            $inv->update(['opened_at' => now(), 'status' => in_array($inv->status, ['pending', 'sent']) ? 'opened' : $inv->status]);
        }

        $title = 'Survei Pengguna Lulusan';
        $constant = ['token' => $token];
        $vue = "<employer-survey-page :title='" . json_encode($title) . "' :constant='" . e(json_encode($constant)) . "' />";

        return view('layouts.portal', compact('vue', 'title'));
    }

    public function read(Request $request, string $token)
    {
        [$period, $inv] = $this->resolve($token);

        $response = $inv ? Response::where('invitation_id', $inv->id)->first() : null;

        return response()->json([
            'period' => [
                'id' => $period->id, 'name' => $period->name, 'end_date' => $period->end_date?->toDateString(),
                'is_running' => $period->is_running,
            ],
            'schema' => $period->questionnaire->toSurveySchema(),
            'prefill' => [
                'company_name' => $inv?->employer?->company_name,
                'contact_name' => $inv?->employer?->contact_name,
                'contact_position' => $inv?->employer?->contact_position,
                'email' => $inv?->employer?->email,
                'alumni_name' => $inv?->alumni?->name,
                'alumni_prodi' => $inv?->alumni?->studyProgram?->full_name,
            ],
            'answers' => $response ? (object) $response->answerMap() : (object) [],
            'status' => $response?->status ?? 'new',
            'respondent' => $inv ? [
                'name' => $inv->employer?->contact_name ?: $inv->employer?->company_name,
                'company' => $inv->employer?->company_name,
                'alumni' => $inv->alumni?->name,
            ] : null,
        ]);
    }

    public function write(Request $request, string $token)
    {
        [$period, $inv] = $this->resolve($token);

        if (! in_array($request->req, ['draft', 'submit'])) {
            abort(404);
        }
        if (! $period->is_running) {
            return response()->json(['message' => 'Periode survei sudah ditutup.'], 422);
        }

        // formulir umum tidak menyimpan draf (tidak ada identitas sesi)
        if (! $inv && $request->req === 'draft') {
            return response()->json(['status' => 'new', 'progress' => 0]);
        }

        $answers = (array) $request->input('answers', []);

        $response = DB::transaction(function () use ($inv, $period, $answers, $request) {
            if ($inv) {
                $response = Response::firstOrNew(['invitation_id' => $inv->id]);
                if ($response->exists && $response->status === 'submitted') {
                    abort(response()->json(['message' => 'Survei ini sudah dikirim. Terima kasih.'], 422));
                }
                $employerId = $inv->employer_id;
                $alumni = $inv->alumni;
            } else {
                // formulir umum: buat / cari data instansi dari jawaban
                $response = new Response();
                $company = trim((string) ($answers['P1']['value'] ?? ''));
                $employer = Employer::firstOrCreate(
                    ['company_name' => $company ?: 'Tanpa Nama', 'email' => $answers['P6']['value'] ?? null],
                    ['contact_name' => $answers['P4']['value'] ?? null, 'contact_position' => $answers['P5']['value'] ?? null]
                );
                $employerId = $employer->id;
                $alumniName = trim((string) ($answers['P8']['value'] ?? ''));
                $alumni = $alumniName ? Alumni::where('name', $alumniName)->first() : null;
            }

            $response->fill([
                'tracer_period_id' => $period->id,
                'questionnaire_id' => $period->questionnaire_id,
                'target' => 'employer',
                'employer_id' => $employerId,
                'alumni_id' => $alumni?->id,
                'study_program_id' => $alumni?->study_program_id,
                'graduation_year' => $alumni?->graduation_year,
                'source' => 'online',
                'ip_address' => $request->ip(),
                'user_agent' => mb_substr((string) $request->userAgent(), 0, 250),
            ]);
            $response->save();

            return $response;
        });

        $response = ResponseService::save($response, $answers, $request->req === 'submit');

        return response()->json(['status' => $response->status, 'progress' => $response->progress]);
    }
}
