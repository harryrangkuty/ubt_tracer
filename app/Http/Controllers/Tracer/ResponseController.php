<?php

namespace App\Http\Controllers\Tracer;

use App\Exports\ArrayExport;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\Portal\AlumniSurveyController;
use App\Models\MasterData\Alumni;
use App\Models\MasterData\Faculty;
use App\Models\MasterData\StudyProgram;
use App\Models\Tracer\Questionnaire;
use App\Models\Tracer\Response;
use App\Models\Tracer\TracerPeriod;
use App\Services\ResponseService;
use App\Services\TracerAnalyticsService;
use Illuminate\Http\Request;
use Maatwebsite\Excel\Facades\Excel;

/**
 * Data respons: monitoring isian, detail jawaban, entri manual (kuesioner cetak), validasi data.
 */
class ResponseController extends AuthController
{
    public function __invoke(Request $request)
    {
        $title = 'Data Respons';
        $scoped = $request->user()->scopedStudyProgramIds();
        $constant = [
            'periods' => TracerPeriod::orderByDesc('year')->orderByDesc('id')->get(['id', 'name', 'stage', 'questionnaire_id']),
            'faculties' => Faculty::orderBy('name')->get(['id', 'code', 'name']),
            'prodis' => StudyProgram::when($scoped !== null, fn ($q) => $q->whereIn('id', $scoped ?: [0]))->orderBy('name')->get(['id', 'faculty_id', 'name', 'level']),
            'employment' => TracerAnalyticsService::EMPLOYMENT_LABELS,
            'urls' => ['excel' => route('responses.excel', [], false)],
        ];
        $vue = "<response-page :title='" . json_encode($title) . "' :constant='" . e(json_encode($constant)) . "' />";

        return response()->view('layouts.antd', compact('vue', 'title'));
    }

    protected function query(Request $request)
    {
        $scoped = $request->user()->scopedStudyProgramIds();

        return Response::query()
            ->with(['alumni:id,nim,name', 'employer:id,company_name', 'studyProgram:id,name,level', 'period:id,name,stage', 'enteredBy'])
            ->when($request->target, fn ($q) => $q->where('target', $request->target))
            ->when($request->period_id, fn ($q) => $q->where('tracer_period_id', $request->period_id))
            ->when($request->status, fn ($q) => $q->where('status', $request->status))
            ->when($request->source, fn ($q) => $q->where('source', $request->source))
            ->when($request->is_valid !== null && $request->is_valid !== '', fn ($q) => $q->where('is_valid', (bool) $request->is_valid))
            ->when($request->employment_status, fn ($q) => $q->where('employment_status', $request->employment_status))
            ->when($scoped !== null, fn ($q) => $q->whereIn('study_program_id', $scoped ?: [0]))
            ->when($request->study_program_id, fn ($q) => $q->where('study_program_id', $request->study_program_id))
            ->when($request->faculty_id, fn ($q) => $q->whereHas('studyProgram', fn ($s) => $s->where('faculty_id', $request->faculty_id)))
            ->when($request->graduation_year, fn ($q) => $q->where('graduation_year', $request->graduation_year))
            ->when($request->search, fn ($q) => $q->where(fn ($w) => $w
                ->whereHas('alumni', fn ($a) => $a->where('name', 'like', "%{$request->search}%")->orWhere('nim', 'like', "%{$request->search}%"))
                ->orWhereHas('employer', fn ($e) => $e->where('company_name', 'like', "%{$request->search}%"))
                ->orWhere('company_name', 'like', "%{$request->search}%")));
    }

    public function read(Request $request)
    {
        if ($request->req === 'table') {
            $data = $this->query($request)->latest('updated_at')->paginate($this->per_page());

            return response()->json(['models' => $data]);
        }

        if ($request->req === 'detail') {
            $r = Response::with(['alumni.studyProgram', 'employer', 'period', 'enteredBy'])->findOrFail($request->id);
            $schema = Questionnaire::findOrFail($r->questionnaire_id)->toSurveySchema();

            return response()->json(['model' => $r, 'schema' => $schema, 'answers' => (object) $r->answerMap()]);
        }

        // skema + prefill untuk entri manual
        if ($request->req === 'entry_schema') {
            $period = TracerPeriod::with('questionnaire')->findOrFail($request->period_id);
            $alumni = $request->alumni_id ? Alumni::findOrFail($request->alumni_id) : null;
            $existing = $alumni ? Response::where('tracer_period_id', $period->id)->where('alumni_id', $alumni->id)->where('target', 'alumni')->first() : null;

            return response()->json([
                'schema' => $period->questionnaire->toSurveySchema(),
                'prefill' => $alumni ? AlumniSurveyController::prefill($alumni) : (object) [],
                'answers' => $existing ? (object) $existing->answerMap() : (object) [],
                'response_id' => $existing?->id,
                'status' => $existing?->status,
            ]);
        }

        abort(404);
    }

    public function write(Request $request)
    {
        // Entri manual dari kuesioner cetak / wawancara (Pedoman BAB V 5.1 no.4)
        if ($request->req === 'manual_entry' || ($request->manual && in_array($request->req, ['draft', 'submit']))) {
            $this->validate($request, [
                'period_id' => 'required|exists:tracer_periods,id',
                'alumni_id' => 'required|exists:alumni,id',
            ], [
                'period_id.required' => 'Pilih periode survei.',
                'alumni_id.required' => 'Pilih alumni.',
            ]);
            $period = TracerPeriod::findOrFail($request->period_id);
            $alumni = Alumni::findOrFail($request->alumni_id);

            $response = Response::firstOrNew(['tracer_period_id' => $period->id, 'alumni_id' => $alumni->id, 'target' => 'alumni']);
            $response->fill([
                'questionnaire_id' => $period->questionnaire_id,
                'study_program_id' => $alumni->study_program_id,
                'graduation_year' => $alumni->graduation_year,
                'source' => $response->exists ? $response->source : 'manual',
                'entered_by' => $request->user()->id,
                'notes' => $request->notes,
            ]);
            $response->save();

            ResponseService::save($response, (array) $request->input('answers', []), $request->req === 'submit' || (bool) $request->submit);

            return response()->json(true);
        }

        if ($request->req === 'validity') {
            $r = Response::findOrFail($request->id);
            $r->is_valid = (bool) $request->is_valid;
            $r->notes = $request->notes ?? $r->notes;
            $r->save();

            return response()->json(true);
        }

        if ($request->req === 'reopen') {
            $r = Response::findOrFail($request->id);
            $r->status = 'draft';
            $r->submitted_at = null;
            $r->save();

            return response()->json(true);
        }

        if ($request->req === 'delete') {
            $r = Response::find($request->id);
            if (! $r) {
                return response()->json(['message' => 'Data tidak ditemukan'], 404);
            }
            $r->answers()->delete();
            $r->delete();

            return response()->json(true);
        }

        abort(404);
    }

    /** Ekspor data mentah (semua jawaban per kode pertanyaan) */
    public function excel(Request $request)
    {
        $request->validate(['period_id' => 'required'], ['period_id.required' => 'Pilih periode survei untuk ekspor data mentah.']);
        $period = TracerPeriod::findOrFail($request->period_id);
        $schema = $period->questionnaire->toSurveySchema();

        // kolom: tiap pertanyaan; matriks dipecah per baris (dan kolom)
        $cols = [];
        foreach ($schema['sections'] as $s) {
            foreach ($s['questions'] as $q) {
                $settings = (array) $q['settings'];
                if ($q['type'] === 'matrix') {
                    foreach ($settings['rows'] ?? [] as $r) {
                        $cols[] = [$q['code'], $r['key'], null, $r['key']];
                    }
                } elseif ($q['type'] === 'matrix_dual') {
                    foreach ($settings['rows'] ?? [] as $r) {
                        foreach ($settings['columns'] ?? [] as $c) {
                            $cols[] = [$q['code'], $r['key'], $c['key'], $r['key'] . '_' . $c['key']];
                        }
                    }
                } else {
                    $cols[] = [$q['code'], null, null, $q['code']];
                    if (collect($q['options'])->contains('other', true)) {
                        $cols[] = [$q['code'], '__other', null, $q['code'] . '_lainnya'];
                    }
                }
            }
        }

        $responses = $this->query($request)->with('answers')->where('tracer_period_id', $period->id)->get();
        $rows = $responses->map(function ($r) use ($cols) {
            $map = $r->answers->keyBy('question_code');
            $row = [
                $r->id, $r->alumni?->nim, $r->alumni?->name ?? $r->employer?->company_name, $r->studyProgram?->full_name,
                $r->graduation_year, $r->status, $r->is_valid ? 'Valid' : 'Tidak Valid', $r->progress, $r->source,
                $r->submitted_at?->format('Y-m-d H:i'),
            ];
            foreach ($cols as [$code, $rowKey, $colKey]) {
                $a = $map->get($code);
                if (! $a) {
                    $row[] = '';

                    continue;
                }
                if ($rowKey === '__other') {
                    $row[] = $a->other_text;

                    continue;
                }
                $v = $a->decoded_value;
                if ($rowKey) {
                    $v = $v[$rowKey] ?? '';
                    if ($colKey) {
                        $v = is_array($v) ? ($v[$colKey] ?? '') : '';
                    }
                }
                $row[] = is_array($v) ? implode('; ', $v) : $v;
            }

            return $row;
        })->all();

        $headings = array_merge(['ID', 'NIM', 'Nama', 'Program Studi', 'Tahun Lulus', 'Status', 'Validitas', 'Progres (%)', 'Sumber', 'Waktu Kirim'], array_column($cols, 3));

        return Excel::download(new ArrayExport($headings, $rows, 'Data Mentah'), 'data-mentah-' . str($period->name)->slug() . '.xlsx');
    }
}
