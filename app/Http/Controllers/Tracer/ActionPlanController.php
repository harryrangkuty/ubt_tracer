<?php

namespace App\Http\Controllers\Tracer;

use App\Http\Controllers\AuthController;
use App\Models\MasterData\StudyProgram;
use App\Models\Tracer\ActionPlan;
use App\Models\Tracer\TracerPeriod;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/** Rencana Tindak Lanjut (RTL) hasil tracer study - Pedoman BAB VI 6.4 */
class ActionPlanController extends AuthController
{
    public const STATUS = [
        'planned' => 'Direncanakan',
        'in_progress' => 'Berjalan',
        'done' => 'Selesai',
        'cancelled' => 'Dibatalkan',
    ];

    public function __invoke(Request $request)
    {
        $title = 'Rencana Tindak Lanjut (RTL)';
        $scoped = $request->user()->scopedStudyProgramIds();
        $constant = [
            'periods' => TracerPeriod::orderByDesc('year')->get(['id', 'name']),
            'prodis' => StudyProgram::when($scoped !== null, fn ($q) => $q->whereIn('id', $scoped ?: [0]))->orderBy('name')->get(['id', 'name', 'level']),
            'categories' => ActionPlan::CATEGORIES,
            'statuses' => self::STATUS,
        ];
        $vue = "<action-plan-page :title='" . json_encode($title) . "' :constant='" . e(json_encode($constant)) . "' />";

        return response()->view('layouts.antd', compact('vue', 'title'));
    }

    public function read(Request $request)
    {
        $scoped = $request->user()->scopedStudyProgramIds();
        $base = ActionPlan::query()
            ->when($scoped !== null, fn ($q) => $q->whereIn('study_program_id', $scoped ?: [0]))
            ->when($request->period_id, fn ($q) => $q->where('tracer_period_id', $request->period_id))
            ->when($request->study_program_id, fn ($q) => $q->where('study_program_id', $request->study_program_id))
            ->when($request->category, fn ($q) => $q->where('category', $request->category));

        if ($request->req === 'table') {
            $data = (clone $base)
                ->with(['period:id,name', 'studyProgram:id,name,level', 'creator', 'updater'])
                ->when($request->status, fn ($q) => $q->where('status', $request->status))
                ->when($request->search, fn ($q) => $q->where(fn ($w) => $w->where('issue', 'like', "%{$request->search}%")->orWhere('plan', 'like', "%{$request->search}%")->orWhere('pic', 'like', "%{$request->search}%")))
                ->orderByRaw("CASE status WHEN 'in_progress' THEN 0 WHEN 'planned' THEN 1 WHEN 'done' THEN 2 ELSE 3 END")
                ->orderBy('due_date')
                ->paginate($this->per_page());

            return response()->json(['models' => $data]);
        }

        if ($request->req === 'summary') {
            $all = (clone $base)->get(['status', 'progress', 'due_date']);

            return response()->json([
                'total' => $all->count(),
                'done' => $all->where('status', 'done')->count(),
                'in_progress' => $all->where('status', 'in_progress')->count(),
                'planned' => $all->where('status', 'planned')->count(),
                'overdue' => $all->filter(fn ($a) => ! in_array($a->status, ['done', 'cancelled']) && $a->due_date && $a->due_date->isPast())->count(),
                'avg_progress' => round($all->where('status', '!=', 'cancelled')->avg('progress') ?? 0),
            ]);
        }

        abort(404);
    }

    public function write(Request $request)
    {
        if ($request->req === 'write') {
            $this->validate($request, [
                'category' => 'required|in:' . implode(',', array_keys(ActionPlan::CATEGORIES)),
                'issue' => 'required|string',
                'plan' => 'required|string',
                'status' => 'required|in:' . implode(',', array_keys(self::STATUS)),
                'progress' => 'required|integer|min:0|max:100',
                'due_date' => 'nullable|date',
            ], [
                'category.required' => 'Kategori wajib dipilih.',
                'issue.required' => 'Identifikasi masalah wajib diisi.',
                'plan.required' => 'Rencana perbaikan wajib diisi.',
            ]);

            $scoped = $request->user()->scopedStudyProgramIds();
            if ($scoped !== null && ! in_array((int) $request->study_program_id, $scoped)) {
                return response()->json(['message' => 'Program studi di luar cakupan akun Anda.'], 422);
            }

            $data = ActionPlan::find($request->id) ?? new ActionPlan;
            $data->fill($request->only(['tracer_period_id', 'study_program_id', 'category', 'issue', 'plan', 'target', 'indicator', 'pic', 'due_date', 'status', 'progress', 'evidence']));
            if ($data->status === 'done') {
                $data->progress = 100;
            }
            DB::transaction(fn () => $data->save());

            return response()->json(true);
        }

        if ($request->req === 'delete') {
            $data = ActionPlan::find($request->id);
            if (! $data) {
                return response()->json(['message' => 'Data tidak ditemukan'], 404);
            }
            $data->delete();

            return response()->json(true);
        }

        abort(404);
    }
}
