<?php

namespace App\Http\Controllers\MasterData;

use App\Http\Controllers\AuthController;
use App\Models\MasterData\Faculty;
use App\Models\MasterData\StudyProgram;
use App\Models\Unit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class StudyProgramController extends AuthController
{
    public function __invoke(Request $request)
    {
        $title = 'Program Studi';
        $constant = [
            'faculties' => Faculty::orderBy('name')->get(['id', 'code', 'name']),
            'levels' => ['D3', 'D4', 'S1', 'S2', 'S3', 'Profesi'],
            'units' => Unit::getProdi(),
        ];
        $vue = "<study-program-page :title='" . json_encode($title) . "' :constant='" . e(json_encode($constant)) . "' />";

        return response()->view('layouts.antd', compact('vue', 'title'));
    }

    public function read(Request $request)
    {
        if ($request->req === 'table') {
            $data = StudyProgram::query()
                ->with(['faculty:id,code,name', 'unit:id,code,name', 'creator', 'updater'])
                ->withCount('alumni')
                ->when($request->faculty_id, fn ($q) => $q->where('faculty_id', $request->faculty_id))
                ->when($request->search, fn ($q) => $q->where(fn ($w) => $w->where('name', 'like', "%{$request->search}%")->orWhere('code', 'like', "%{$request->search}%")))
                ->orderBy('faculty_id')->orderBy('name')
                ->paginate($this->per_page());

            return response()->json(['models' => $data]);
        }

        if ($request->req === 'options') {
            $scoped = $request->user()?->scopedStudyProgramIds();

            return response()->json(
                StudyProgram::with('faculty:id,code,name')
                    ->when($scoped !== null, fn ($q) => $q->whereIn('id', $scoped ?: [0]))
                    ->when($request->faculty_id, fn ($q) => $q->where('faculty_id', $request->faculty_id))
                    ->orderBy('faculty_id')->orderBy('name')->get(['id', 'faculty_id', 'code', 'name', 'level'])
            );
        }

        abort(404);
    }

    public function write(Request $request)
    {
        if ($request->req === 'write') {
            $this->validate($request, [
                'unit_id' => 'nullable|exists:units,id|unique:study_programs,unit_id,' . ($request->id ?? 'NULL') . ',id,deleted_at,NULL',
                'faculty_id' => 'required|exists:faculties,id',
                'code' => 'required|string|max:20|unique:study_programs,code,' . ($request->id ?? 'NULL') . ',id,deleted_at,NULL',
                'dikti_code' => 'nullable|string|max:20',
                'name' => 'required|string|max:255',
                'level' => 'required|string|max:10',
                'normal_semesters' => 'required|integer|min:1|max:20',
                'accreditation' => 'nullable|string|max:30',
                'head_name' => 'nullable|string|max:255',
                'is_active' => 'required|boolean',
            ], [
                'unit_id.unique' => 'Unit SI-DARA ini sudah ditautkan ke prodi lain.',
                'faculty_id.required' => 'Fakultas wajib dipilih.',
                'code.required' => 'Kode prodi wajib diisi.',
                'code.unique' => 'Kode prodi sudah digunakan.',
                'name.required' => 'Nama prodi wajib diisi.',
                'level.required' => 'Jenjang wajib dipilih.',
                'normal_semesters.required' => 'Masa studi normal wajib diisi.',
            ]);

            $data = StudyProgram::find($request->id) ?? new StudyProgram;
            $data->fill($request->only(['unit_id', 'faculty_id', 'code', 'dikti_code', 'name', 'level', 'normal_semesters', 'accreditation', 'head_name', 'is_active']));

            DB::transaction(fn () => $data->save());

            return response()->json(true);
        }

        if ($request->req === 'delete') {
            $data = StudyProgram::withCount('alumni')->find($request->id);
            if (! $data) {
                return response()->json(['message' => 'Data tidak ditemukan'], 404);
            }
            if ($data->alumni_count > 0) {
                return response()->json(['message' => 'Program studi masih memiliki data alumni.'], 422);
            }
            $data->delete();

            return response()->json(true);
        }

        abort(404);
    }
}
