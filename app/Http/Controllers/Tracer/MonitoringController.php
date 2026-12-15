<?php

namespace App\Http\Controllers\Tracer;

use App\Http\Controllers\AuthController;
use App\Models\Tracer\TracerPeriod;
use App\Services\TracerAnalyticsService;
use Illuminate\Http\Request;

/** Monitoring response rate per fakultas & program studi */
class MonitoringController extends AuthController
{
    public function __invoke(Request $request)
    {
        $title = 'Monitoring Response Rate';
        $constant = [
            'periods' => TracerPeriod::where('stage', '!=', 'user_survey')->orderByDesc('year')->orderByDesc('id')->get(['id', 'name', 'status', 'target_response_rate']),
            'dikti_min' => (int) setting('dikti_min_response_rate', 20),
        ];
        $vue = "<monitoring-page :title='" . json_encode($title) . "' :constant='" . e(json_encode($constant)) . "' />";

        return response()->view('layouts.antd', compact('vue', 'title'));
    }

    public function read(Request $request)
    {
        $f = TracerAnalyticsService::filters($request->all(), $request->user()->scopedStudyProgramIds());

        if ($request->req === 'summary') {
            $o = TracerAnalyticsService::overview($f);

            return response()->json([
                'kpi' => $o['kpi'],
                'monthly' => $o['monthly'],
                'faculties' => TracerAnalyticsService::byFaculty($f),
                'prodis' => TracerAnalyticsService::byStudyProgram($f),
            ]);
        }

        abort(404);
    }
}
