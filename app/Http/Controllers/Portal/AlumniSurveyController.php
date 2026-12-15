<?php

namespace App\Http\Controllers\Portal;

use App\Http\Controllers\Controller;
use App\Models\MasterData\Alumni;
use App\Models\Tracer\Invitation;
use App\Models\Tracer\Response;
use App\Models\Tracer\TracerPeriod;
use App\Services\ResponseService;
use Illuminate\Http\Request;

/**
 * Pengisian kuesioner tracer oleh alumni (portal).
 */
class AlumniSurveyController extends Controller
{
    public function __construct()
    {
        date_default_timezone_set('Asia/Jakarta');
    }

    protected function period(Request $request, $periodId): TracerPeriod
    {
        /** @var Alumni $alumni */
        $alumni = $request->attributes->get('alumni');
        $period = TracerPeriod::with('questionnaire')->findOrFail($periodId);

        abort_if($period->stage === 'user_survey', 404);

        $invited = Invitation::where('tracer_period_id', $period->id)->where('alumni_id', $alumni->id)->exists();
        abort_unless($invited || ($period->allow_public_access && $period->coversGraduationYear($alumni->graduation_year)), 403,
            'Periode survei ini tidak ditujukan untuk angkatan Anda.');

        return $period;
    }

    public function __invoke(Request $request, $periodId)
    {
        $period = $this->period($request, $periodId);
        $title = $period->name;
        $constant = ['period_id' => $period->id];
        $vue = "<portal-survey-page :title='" . json_encode($title) . "' :constant='" . e(json_encode($constant)) . "' />";

        return view('layouts.portal', compact('vue', 'title'));
    }

    public function read(Request $request, $periodId)
    {
        $period = $this->period($request, $periodId);
        /** @var Alumni $alumni */
        $alumni = $request->attributes->get('alumni');

        if ($request->req === 'schema') {
            $response = Response::where('tracer_period_id', $period->id)->where('alumni_id', $alumni->id)->where('target', 'alumni')->first();

            return response()->json([
                'period' => [
                    'id' => $period->id, 'name' => $period->name, 'stage_label' => $period->stage_label,
                    'end_date' => $period->end_date?->toDateString(), 'is_running' => $period->is_running,
                ],
                'schema' => $period->questionnaire->toSurveySchema(),
                'prefill' => self::prefill($alumni),
                'answers' => $response ? (object) $response->answerMap() : (object) [],
                'status' => $response?->status ?? 'new',
                'current_section' => $response?->current_section,
                'respondent' => [
                    'name' => $alumni->name, 'nim' => $alumni->nim, 'prodi' => $alumni->studyProgram?->full_name,
                    'graduation_year' => $alumni->graduation_year,
                ],
            ]);
        }

        abort(404);
    }

    public function write(Request $request, $periodId)
    {
        $period = $this->period($request, $periodId);
        /** @var Alumni $alumni */
        $alumni = $request->attributes->get('alumni');

        if (in_array($request->req, ['draft', 'submit'])) {
            if (! $period->is_running) {
                return response()->json(['message' => 'Periode survei sudah ditutup / belum dibuka.'], 422);
            }

            $response = Response::firstOrNew([
                'tracer_period_id' => $period->id, 'alumni_id' => $alumni->id, 'target' => 'alumni',
            ]);

            if ($response->exists && $response->status === 'submitted' && $request->req === 'draft') {
                return response()->json(['message' => 'Kuesioner sudah dikirim.'], 422);
            }

            $response->fill([
                'questionnaire_id' => $period->questionnaire_id,
                'invitation_id' => Invitation::where('tracer_period_id', $period->id)->where('alumni_id', $alumni->id)->value('id'),
                'study_program_id' => $alumni->study_program_id,
                'graduation_year' => $alumni->graduation_year,
                'source' => 'online',
                'ip_address' => $request->ip(),
                'user_agent' => mb_substr((string) $request->userAgent(), 0, 250),
            ]);
            $response->save();

            if ($response->invitation_id) {
                Invitation::whereKey($response->invitation_id)->whereIn('status', ['pending', 'sent', 'opened', 'failed'])->update(['status' => 'started']);
            }

            $response = ResponseService::save($response, (array) $request->input('answers', []), $request->req === 'submit', $request->input('current_section'));

            return response()->json(['status' => $response->status, 'progress' => $response->progress]);
        }

        abort(404);
    }

    public static function prefill(Alumni $alumni): array
    {
        return [
            'name' => $alumni->name,
            'gender' => $alumni->gender,
            'birth_date' => $alumni->birth_date?->toDateString(),
            'phone' => $alumni->phone,
            'email' => $alumni->email,
            'city' => $alumni->city,
            'province' => $alumni->province,
            'nationality' => $alumni->nationality,
            'gpa' => $alumni->gpa,
        ];
    }
}
