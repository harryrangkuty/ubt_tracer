<?php

namespace App\Http\Controllers\Reports;

use App\Http\Controllers\AuthController;
use App\Models\MasterData\Alumni;
use App\Models\MasterData\Faculty;
use App\Models\MasterData\StudyProgram;
use App\Models\Tracer\TracerPeriod;
use App\Services\TracerAnalyticsService;
use Illuminate\Http\Request;

/** Analisis indikator utama tracer study alumni (Pedoman BAB V 5.2) */
class AnalyticsController extends AuthController
{
    public function __invoke(Request $request)
    {
        $title = 'Analisis Tracer Study';
        $scoped = $request->user()->scopedStudyProgramIds();
        $constant = [
            'periods' => TracerPeriod::where('stage', '!=', 'user_survey')->orderByDesc('year')->orderByDesc('id')->get(['id', 'name']),
            'faculties' => Faculty::orderBy('name')->get(['id', 'code', 'name']),
            'prodis' => StudyProgram::when($scoped !== null, fn ($q) => $q->whereIn('id', $scoped ?: [0]))->orderBy('name')->get(['id', 'faculty_id', 'name', 'level']),
            'years' => Alumni::query()->distinct()->orderByDesc('graduation_year')->pluck('graduation_year'),
        ];
        $vue = "<analytics-page :title='" . json_encode($title) . "' :constant='" . e(json_encode($constant)) . "' />";

        return response()->view('layouts.antd', compact('vue', 'title'));
    }

    public function read(Request $request)
    {
        $f = TracerAnalyticsService::filters($request->all(), $request->user()->scopedStudyProgramIds());

        return match ($request->req) {
            'overview' => response()->json(TracerAnalyticsService::overview($f) + ['prodis' => TracerAnalyticsService::byStudyProgram($f)]),
            'satisfaction' => response()->json(TracerAnalyticsService::matrixStats($f, 'satisfaction')),
            'competency' => response()->json(TracerAnalyticsService::competencyGap($f)),
            'feedback' => response()->json([
                'improvement' => TracerAnalyticsService::choiceStats($f, 'improvement'),
                'job_search' => TracerAnalyticsService::choiceStats($f, 'job_search_method'),
                'job_reason' => TracerAnalyticsService::choiceStats($f, 'job_reason'),
                'suggestions' => TracerAnalyticsService::openAnswers($f, 'F5'),
                'new_prodi' => TracerAnalyticsService::openAnswers($f, 'F3', 30),
            ]),
            default => abort(404),
        };
    }
}
