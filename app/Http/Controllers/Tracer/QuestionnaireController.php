<?php

namespace App\Http\Controllers\Tracer;

use App\Http\Controllers\AuthController;
use App\Models\Tracer\Question;
use App\Models\Tracer\Questionnaire;
use App\Models\Tracer\QuestionnaireSection;
use App\Models\Tracer\Response;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/**
 * Daftar kuesioner + Question Builder (bagian, pertanyaan, tipe, logika kondisional).
 */
class QuestionnaireController extends AuthController
{
    public function __invoke(Request $request)
    {
        if ($request->req === 'builder') {
            $q = Questionnaire::findOrFail($request->id);
            $title = 'Builder: ' . $q->title;
            $constant = [
                'id' => $q->id,
                'types' => Question::TYPES,
                'indicators' => Question::INDICATORS,
                'preview_url' => route('questionnaires.preview', ['id' => $q->id], false),
            ];
            $vue = "<questionnaire-builder-page :title='" . e(json_encode($title)) . "' :constant='" . e(json_encode($constant)) . "' />";
        } else {
            $title = 'Kuesioner';
            $vue = "<questionnaire-page :title='" . json_encode($title) . "' />";
        }

        return response()->view('layouts.antd', compact('vue', 'title'));
    }

    /** Pratinjau kuesioner seperti tampilan responden */
    public function preview($id)
    {
        $q = Questionnaire::findOrFail($id);
        $title = 'Pratinjau: ' . $q->title;
        $constant = ['schema' => $q->toSurveySchema(), 'preview' => true];
        $vue = "<survey-preview-page :constant='" . e(json_encode($constant)) . "' />";

        return view('layouts.portal', compact('vue', 'title'));
    }

    public function read(Request $request)
    {
        if ($request->req === 'table') {
            $data = Questionnaire::query()
                ->withCount(['sections', 'questions', 'periods'])
                ->withCount(['responses as submitted_count' => fn ($q) => $q->where('status', 'submitted')])
                ->with(['creator', 'updater'])
                ->when($request->target, fn ($q) => $q->where('target', $request->target))
                ->when($request->search, fn ($q) => $q->where(fn ($w) => $w->where('title', 'like', "%{$request->search}%")->orWhere('code', 'like', "%{$request->search}%")))
                ->latest('id')
                ->paginate($this->per_page());

            return response()->json(['models' => $data]);
        }

        if ($request->req === 'options') {
            return response()->json(Questionnaire::where('is_active', true)->when($request->target, fn ($q) => $q->where('target', $request->target))
                ->orderBy('title')->get(['id', 'code', 'title', 'target']));
        }

        if ($request->req === 'structure') {
            $q = Questionnaire::with(['sections.questions'])->findOrFail($request->id);
            $q->has_responses = Response::where('questionnaire_id', $q->id)->where('status', 'submitted')->exists();

            return response()->json(['model' => $q]);
        }

        abort(404);
    }

    public function write(Request $request)
    {
        // ===== KUESIONER =====
        if ($request->req === 'write') {
            $this->validate($request, [
                'code' => 'required|string|max:40|unique:questionnaires,code,' . ($request->id ?? 'NULL') . ',id,deleted_at,NULL',
                'title' => 'required|string|max:255',
                'target' => 'required|in:alumni,employer',
                'version' => 'nullable|string|max:20',
                'is_active' => 'required|boolean',
            ], [
                'code.required' => 'Kode kuesioner wajib diisi.',
                'code.unique' => 'Kode kuesioner sudah digunakan.',
                'title.required' => 'Judul kuesioner wajib diisi.',
                'target.required' => 'Sasaran wajib dipilih.',
            ]);

            $data = Questionnaire::find($request->id) ?? new Questionnaire;
            $data->fill($request->only(['code', 'title', 'target', 'version', 'description', 'intro_text', 'closing_text', 'is_active']));
            DB::transaction(fn () => $data->save());

            return response()->json(['id' => $data->id]);
        }

        if ($request->req === 'delete') {
            $data = Questionnaire::withCount('periods')->find($request->id);
            if (! $data) {
                return response()->json(['message' => 'Data tidak ditemukan'], 404);
            }
            if ($data->periods_count > 0) {
                return response()->json(['message' => 'Kuesioner sudah dipakai pada periode survei.'], 422);
            }
            $data->delete();

            return response()->json(true);
        }

        if ($request->req === 'duplicate') {
            $src = Questionnaire::with('sections.questions')->findOrFail($request->id);
            $copy = DB::transaction(function () use ($src) {
                $copy = $src->replicate(['is_locked']);
                $copy->code = mb_substr($src->code, 0, 32) . '-' . now()->format('His');
                $copy->title = $src->title . ' (Salinan)';
                $copy->save();
                foreach ($src->sections as $s) {
                    $ns = $s->replicate();
                    $ns->questionnaire_id = $copy->id;
                    $ns->save();
                    foreach ($s->questions as $q) {
                        $nq = $q->replicate();
                        $nq->questionnaire_id = $copy->id;
                        $nq->section_id = $ns->id;
                        $nq->save();
                    }
                }

                return $copy;
            });

            return response()->json(['id' => $copy->id]);
        }

        // ===== BAGIAN =====
        if ($request->req === 'section') {
            $this->validate($request, [
                'questionnaire_id' => 'required|exists:questionnaires,id',
                'code' => 'required|string|max:10',
                'title' => 'required|string|max:255',
            ], [
                'code.required' => 'Kode bagian wajib diisi.',
                'title.required' => 'Judul bagian wajib diisi.',
            ]);

            $s = QuestionnaireSection::find($request->id) ?? new QuestionnaireSection;
            $s->fill($request->only(['questionnaire_id', 'code', 'title', 'description', 'icon']));
            if (! $s->exists) {
                $s->order = (int) QuestionnaireSection::where('questionnaire_id', $request->questionnaire_id)->max('order') + 1;
            }
            $s->save();

            return response()->json(true);
        }

        if ($request->req === 'section_delete') {
            $s = QuestionnaireSection::withCount('questions')->findOrFail($request->id);
            if ($s->questions_count > 0) {
                return response()->json(['message' => 'Hapus atau pindahkan pertanyaan di bagian ini terlebih dahulu.'], 422);
            }
            $s->delete();

            return response()->json(true);
        }

        // ===== PERTANYAAN =====
        if ($request->req === 'question') {
            $this->validate($request, [
                'questionnaire_id' => 'required|exists:questionnaires,id',
                'section_id' => 'required|exists:questionnaire_sections,id',
                'code' => 'required|string|max:20',
                'label' => 'required|string',
                'type' => 'required|in:' . implode(',', array_keys(Question::TYPES)),
                'is_required' => 'required|boolean',
                'options' => 'nullable|array',
                'options.*.value' => 'required|string|max:60',
                'options.*.label' => 'required|string|max:255',
            ], [
                'code.required' => 'Kode pertanyaan wajib diisi.',
                'label.required' => 'Teks pertanyaan wajib diisi.',
                'type.required' => 'Tipe pertanyaan wajib dipilih.',
                'options.*.value.required' => 'Nilai opsi wajib diisi.',
                'options.*.label.required' => 'Label opsi wajib diisi.',
            ]);

            $dup = Question::where('questionnaire_id', $request->questionnaire_id)->where('code', $request->code)
                ->where('id', '!=', $request->id ?? 0)->exists();
            if ($dup) {
                return response()->json(['message' => "Kode {$request->code} sudah dipakai pertanyaan lain."], 422);
            }

            if (in_array($request->type, Question::CHOICE_TYPES) && empty($request->options)) {
                return response()->json(['message' => 'Pertanyaan pilihan wajib memiliki minimal 1 opsi.'], 422);
            }
            if (in_array($request->type, ['matrix', 'matrix_dual']) && empty($request->input('settings.rows'))) {
                return response()->json(['message' => 'Pertanyaan matriks wajib memiliki baris.'], 422);
            }

            $q = Question::find($request->id) ?? new Question;
            $q->fill($request->only(['questionnaire_id', 'section_id', 'code', 'label', 'help_text', 'type', 'is_required', 'indicator', 'dikti_code']));
            $q->options = in_array($request->type, Question::CHOICE_TYPES) || $request->type === 'scale' ? array_values($request->options ?? []) : null;
            $q->settings = $request->settings ?: null;
            $logic = $request->logic;
            $q->logic = ! empty($logic['conditions']) ? [
                'match' => $logic['match'] ?? 'all',
                'conditions' => array_values(array_filter($logic['conditions'], fn ($c) => ! empty($c['question']))),
            ] : null;
            if (! $q->exists) {
                $q->order = (int) Question::where('section_id', $request->section_id)->max('order') + 1;
            }
            $q->save();

            return response()->json(['id' => $q->id]);
        }

        if ($request->req === 'question_delete') {
            Question::findOrFail($request->id)->delete();

            return response()->json(true);
        }

        // urutan bagian / pertanyaan: items = [{id, order, section_id?}]
        if ($request->req === 'reorder') {
            DB::transaction(function () use ($request) {
                foreach ((array) $request->items as $it) {
                    if ($request->type === 'section') {
                        QuestionnaireSection::whereKey($it['id'])->update(['order' => $it['order']]);
                    } else {
                        Question::whereKey($it['id'])->update(array_filter([
                            'order' => $it['order'],
                            'section_id' => $it['section_id'] ?? null,
                        ], fn ($v) => $v !== null));
                    }
                }
            });

            return response()->json(true);
        }

        abort(404);
    }
}
