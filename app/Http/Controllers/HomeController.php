<?php

namespace App\Http\Controllers;

use App\Models\MasterData\Faculty;
use App\Models\MasterData\StudyProgram;
use App\Models\Tracer\Response;
use App\Models\Tracer\TracerPeriod;
use App\Services\TracerAnalyticsService;
use Illuminate\Http\Request;

class HomeController extends AuthController
{
    public function __invoke(Request $request)
    {
        $scoped = $request->user()->scopedStudyProgramIds();
        $constant = [
            'periods' => TracerPeriod::where('stage', '!=', 'user_survey')->orderByDesc('year')->orderByDesc('id')->get(['id', 'name', 'status']),
            'faculties' => Faculty::orderBy('name')->get(['id', 'code', 'name']),
            'prodis' => StudyProgram::when($scoped !== null, fn ($q) => $q->whereIn('id', $scoped ?: [0]))->orderBy('name')->get(['id', 'faculty_id', 'name', 'level']),
        ];

        $title = 'Dashboard';

        $vue = "<dashboard-page :title='" . json_encode($title) . "' :constant='" . e(json_encode($constant)) . "' />";

        return view('layouts.antd', compact('vue', 'title'));
    }

    public function read(Request $request)
    {
        if ($request->req === 'dashboard') {
            $f = TracerAnalyticsService::filters($request->all(), $request->user()->scopedStudyProgramIds());
            $overview = TracerAnalyticsService::overview($f);

            $recent = TracerAnalyticsService::responseQuery($f, false)
                ->with(['alumni:id,name,nim', 'studyProgram:id,name,level'])
                ->latest('submitted_at')->limit(8)
                ->get(['id', 'alumni_id', 'study_program_id', 'graduation_year', 'employment_status', 'company_name', 'submitted_at']);

            $running = TracerPeriod::running()->get()->map(function ($p) {
                $pf = TracerAnalyticsService::filters(['period_id' => $p->id]);
                $pop = $p->stage === 'user_survey' ? $p->invitations()->count() : TracerAnalyticsService::populationQuery($pf)->count();
                $sub = Response::where('tracer_period_id', $p->id)->where('status', 'submitted')->count();

                return [
                    'id' => $p->id, 'name' => $p->name, 'stage_label' => $p->stage_label, 'end_date' => $p->end_date?->toDateString(),
                    'days_left' => now()->startOfDay()->diffInDays($p->end_date, false),
                    'population' => $pop, 'submitted' => $sub, 'rate' => TracerAnalyticsService::pct($sub, $pop),
                    'target' => $p->target_response_rate,
                ];
            });

            return response()->json([
                'overview' => $overview,
                'faculties' => TracerAnalyticsService::byFaculty($f),
                'programs' => TracerAnalyticsService::byStudyProgram($f),
                'recent' => $recent,
                'running' => $running,
                'employer' => TracerAnalyticsService::matrixStats(array_merge($f, ['target' => 'employer', 'period_id' => null]), 'employer_rating'),
            ]);
        }

        abort(404);
    }
}
