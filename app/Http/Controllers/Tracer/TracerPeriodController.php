<?php

namespace App\Http\Controllers\Tracer;

use App\Http\Controllers\AuthController;
use App\Models\Tracer\Questionnaire;
use App\Models\Tracer\TracerPeriod;
use App\Services\TracerAnalyticsService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class TracerPeriodController extends AuthController
{
    public function __invoke(Request $request)
    {
        $title = 'Periode Survei';
        $constant = [
            'stages' => TracerPeriod::STAGES,
            'questionnaires' => Questionnaire::where('is_active', true)->orderBy('title')->get(['id', 'title', 'target']),
            'target_rate' => (int) setting('target_response_rate', 30),
        ];
        $vue = "<tracer-period-page :title='" . json_encode($title) . "' :constant='" . e(json_encode($constant)) . "' />";

        return response()->view('layouts.antd', compact('vue', 'title'));
    }

    public function read(Request $request)
    {
        if ($request->req === 'table') {
            $data = TracerPeriod::query()
                ->with(['questionnaire:id,title,target', 'creator', 'updater'])
                ->withCount([
                    'invitations',
                    'responses as submitted_count' => fn ($q) => $q->where('status', 'submitted'),
                ])
                ->when($request->status, fn ($q) => $q->where('status', $request->status))
                ->when($request->year, fn ($q) => $q->where('year', $request->year))
                ->when($request->search, fn ($q) => $q->where('name', 'like', "%{$request->search}%"))
                ->orderByDesc('year')->orderByDesc('id')
                ->paginate($this->per_page());

            // populasi & response rate per periode
            $data->getCollection()->transform(function ($p) {
                if ($p->stage === 'user_survey') {
                    $p->population = $p->invitations_count;
                } else {
                    $p->population = TracerAnalyticsService::populationQuery(TracerAnalyticsService::filters(['period_id' => $p->id]))->count();
                }
                $p->response_rate = TracerAnalyticsService::pct($p->submitted_count, $p->population);

                return $p;
            });

            return response()->json(['models' => $data]);
        }

        if ($request->req === 'options') {
            return response()->json(TracerPeriod::orderByDesc('year')->orderByDesc('id')
                ->when($request->target === 'alumni', fn ($q) => $q->where('stage', '!=', 'user_survey'))
                ->when($request->target === 'employer', fn ($q) => $q->where('stage', 'user_survey'))
                ->get(['id', 'name', 'stage', 'year', 'status', 'questionnaire_id']));
        }

        abort(404);
    }

    public function write(Request $request)
    {
        if ($request->req === 'write') {
            $this->validate($request, [
                'name' => 'required|string|max:255',
                'stage' => 'required|in:' . implode(',', array_keys(TracerPeriod::STAGES)),
                'year' => 'required|integer|min:2000|max:2100',
                'questionnaire_id' => 'required|exists:questionnaires,id',
                'graduation_year_from' => 'nullable|integer|min:1980|max:2100',
                'graduation_year_to' => 'nullable|integer|min:1980|max:2100|gte:graduation_year_from',
                'start_date' => 'required|date',
                'end_date' => 'required|date|after_or_equal:start_date',
                'target_response_rate' => 'required|integer|min:1|max:100',
                'reminder_interval_days' => 'required|integer|min:1|max:60',
                'status' => 'required|in:draft,open,closed',
                'allow_public_access' => 'required|boolean',
            ], [
                'name.required' => 'Nama periode wajib diisi.',
                'stage.required' => 'Tahap survei wajib dipilih.',
                'questionnaire_id.required' => 'Kuesioner wajib dipilih.',
                'start_date.required' => 'Tanggal mulai wajib diisi.',
                'end_date.required' => 'Tanggal selesai wajib diisi.',
                'end_date.after_or_equal' => 'Tanggal selesai harus setelah tanggal mulai.',
                'graduation_year_to.gte' => 'Tahun lulus akhir harus >= tahun lulus awal.',
            ]);

            $q = Questionnaire::find($request->questionnaire_id);
            if (($request->stage === 'user_survey') !== ($q->target === 'employer')) {
                return response()->json(['message' => 'Kuesioner tidak sesuai sasaran: survei pengguna lulusan wajib memakai kuesioner sasaran pengguna lulusan.'], 422);
            }

            $data = TracerPeriod::find($request->id) ?? new TracerPeriod;
            $data->fill($request->only([
                'name', 'stage', 'year', 'questionnaire_id', 'graduation_year_from', 'graduation_year_to', 'start_date',
                'end_date', 'target_response_rate', 'reminder_interval_days', 'description', 'status', 'allow_public_access',
            ]));
            DB::transaction(fn () => $data->save());

            return response()->json(true);
        }

        if ($request->req === 'status') {
            $data = TracerPeriod::findOrFail($request->id);
            $data->status = in_array($request->status, ['draft', 'open', 'closed']) ? $request->status : $data->status;
            $data->save();

            return response()->json(true);
        }

        if ($request->req === 'delete') {
            $data = TracerPeriod::withCount('responses')->find($request->id);
            if (! $data) {
                return response()->json(['message' => 'Data tidak ditemukan'], 404);
            }
            if ($data->responses_count > 0) {
                return response()->json(['message' => 'Periode sudah memiliki respons, ubah status menjadi Ditutup.'], 422);
            }
            $data->invitations()->delete();
            $data->delete();

            return response()->json(true);
        }

        abort(404);
    }
}
