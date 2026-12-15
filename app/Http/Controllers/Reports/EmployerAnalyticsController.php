<?php

namespace App\Http\Controllers\Reports;

use App\Http\Controllers\AuthController;
use App\Models\MasterData\Faculty;
use App\Models\MasterData\StudyProgram;
use App\Models\Tracer\Response;
use App\Models\Tracer\TracerPeriod;
use App\Services\TracerAnalyticsService;
use Illuminate\Http\Request;

/** Analisis Survei Kepuasan Pengguna Lulusan */
class EmployerAnalyticsController extends AuthController
{
    public function __invoke(Request $request)
    {
        $title = 'Kepuasan Pengguna Lulusan';
        $scoped = $request->user()->scopedStudyProgramIds();
        $constant = [
            'periods' => TracerPeriod::where('stage', 'user_survey')->orderByDesc('year')->get(['id', 'name']),
            'faculties' => Faculty::orderBy('name')->get(['id', 'code', 'name']),
            'prodis' => StudyProgram::when($scoped !== null, fn ($q) => $q->whereIn('id', $scoped ?: [0]))->orderBy('name')->get(['id', 'faculty_id', 'name', 'level']),
        ];
        $vue = "<employer-analytics-page :title='" . json_encode($title) . "' :constant='" . e(json_encode($constant)) . "' />";

        return response()->view('layouts.antd', compact('vue', 'title'));
    }

    public function read(Request $request)
    {
        $f = TracerAnalyticsService::filters($request->all() + ['target' => 'employer'], $request->user()->scopedStudyProgramIds());
        $f['target'] = 'employer';

        if ($request->req === 'summary') {
            $responses = TracerAnalyticsService::responseQuery($f, false)->get(['id', 'employer_score', 'company_type', 'sector', 'recommend', 'study_program_id']);
            $invited = \App\Models\Tracer\Invitation::where('target', 'employer')
                ->when($f['period_id'], fn ($q) => $q->where('tracer_period_id', $f['period_id']))->count();

            $byProdi = $responses->groupBy('study_program_id')->map(fn ($g, $id) => [
                'name' => StudyProgram::find($id)?->full_name ?? 'Tidak diketahui',
                'n' => $g->count(),
                'score' => round($g->pluck('employer_score')->filter()->avg() ?? 0, 2),
            ])->sortByDesc('score')->values();

            return response()->json([
                'kpi' => [
                    'invited' => $invited,
                    'submitted' => $responses->count(),
                    'response_rate' => TracerAnalyticsService::pct($responses->count(), $invited),
                    'avg_score' => $responses->pluck('employer_score')->filter()->count() ? round($responses->pluck('employer_score')->filter()->avg(), 2) : null,
                    'rehire_rate' => TracerAnalyticsService::pct($responses->filter(fn ($r) => str_starts_with((string) $r->recommend, 'Ya'))->count(), $responses->count()),
                ],
                'aspects' => TracerAnalyticsService::matrixStats($f, 'employer_rating'),
                'improvement' => TracerAnalyticsService::choiceStats($f, 'improvement'),
                'company_type' => collect($responses->pluck('company_type')->filter()->countBy())->map(fn ($v, $k) => ['name' => $k, 'value' => $v])->values(),
                'by_prodi' => $byProdi,
                'suggestions' => TracerAnalyticsService::openAnswers($f, 'P15'),
                'recent' => Response::where('target', 'employer')->where('status', 'submitted')
                    ->when($f['period_id'], fn ($q) => $q->where('tracer_period_id', $f['period_id']))
                    ->when($f['prodi_ids'] !== null, fn ($q) => $q->whereIn('study_program_id', $f['prodi_ids'] ?: [0]))
                    ->with(['employer:id,company_name,contact_name', 'alumni:id,name'])
                    ->latest('submitted_at')->limit(10)->get(['id', 'employer_id', 'alumni_id', 'employer_score', 'submitted_at']),
            ]);
        }

        abort(404);
    }
}
