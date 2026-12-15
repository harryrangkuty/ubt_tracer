<?php

namespace App\Http\Controllers\MasterData;

use App\Http\Controllers\AuthController;
use App\Models\MasterData\Faculty;
use App\Models\Unit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class FacultyController extends AuthController
{
    public function __invoke(Request $request)
    {
        $title = 'Fakultas';
        $constant = ['units' => Unit::getFakultas()];
        $vue = "<faculty-page :title='" . json_encode($title) . "' :constant='" . e(json_encode($constant)) . "' />";

        return response()->view('layouts.antd', compact('vue', 'title'));
    }

    public function read(Request $request)
    {
        if ($request->req === 'table') {
            $data = Faculty::query()
                ->withCount(['studyPrograms'])
                ->with(['unit:id,code,name', 'creator', 'updater'])
                ->when($request->search, fn ($q) => $q->where(fn ($w) => $w->where('name', 'like', "%{$request->search}%")->orWhere('code', 'like', "%{$request->search}%")))
                ->orderBy('code')
                ->paginate($this->per_page());

            return response()->json(['models' => $data]);
        }

        if ($request->req === 'options') {
            return response()->json(Faculty::where('is_active', true)->orderBy('name')->get(['id', 'code', 'name']));
        }

        abort(404);
    }

    public function write(Request $request)
    {
        if ($request->req === 'write') {
            $this->validate($request, [
                'unit_id' => 'nullable|exists:units,id|unique:faculties,unit_id,' . ($request->id ?? 'NULL') . ',id,deleted_at,NULL',
                'code' => 'required|string|max:20|unique:faculties,code,' . ($request->id ?? 'NULL') . ',id,deleted_at,NULL',
                'name' => 'required|string|max:255',
                'dean_name' => 'nullable|string|max:255',
                'color' => 'nullable|string|max:20',
                'is_active' => 'required|boolean',
            ], [
                'unit_id.unique' => 'Unit SI-DARA ini sudah ditautkan ke fakultas lain.',
                'code.required' => 'Kode fakultas wajib diisi.',
                'code.unique' => 'Kode fakultas sudah digunakan.',
                'name.required' => 'Nama fakultas wajib diisi.',
            ]);

            $data = Faculty::find($request->id) ?? new Faculty;
            $data->fill($request->only(['unit_id', 'code', 'name', 'dean_name', 'color', 'is_active']));

            DB::transaction(fn () => $data->save());

            return response()->json(true);
        }

        if ($request->req === 'delete') {
            $data = Faculty::withCount('studyPrograms')->find($request->id);
            if (! $data) {
                return response()->json(['message' => 'Data tidak ditemukan'], 404);
            }
            if ($data->study_programs_count > 0) {
                return response()->json(['message' => 'Fakultas masih memiliki program studi.'], 422);
            }
            $data->delete();

            return response()->json(true);
        }

        abort(404);
    }
}
