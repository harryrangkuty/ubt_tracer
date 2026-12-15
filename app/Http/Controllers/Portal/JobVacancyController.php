<?php

namespace App\Http\Controllers\Portal;

use App\Http\Controllers\AuthController;
use App\Models\Portal\JobVacancy;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class JobVacancyController extends AuthController
{
    public function __invoke(Request $request)
    {
        $title = 'Lowongan Kerja Alumni';
        $vue = "<job-vacancy-page :title='" . json_encode($title) . "' />";

        return response()->view('layouts.antd', compact('vue', 'title'));
    }

    public function read(Request $request)
    {
        if ($request->req === 'table') {
            $data = JobVacancy::query()
                ->with(['creator', 'updater'])
                ->when($request->search, fn ($q) => $q->where(fn ($w) => $w->where('title', 'like', "%{$request->search}%")->orWhere('company_name', 'like', "%{$request->search}%")))
                ->latest('id')
                ->paginate($this->per_page());

            return response()->json(['models' => $data]);
        }

        abort(404);
    }

    public function write(Request $request)
    {
        if ($request->req === 'write') {
            $this->validate($request, [
                'title' => 'required|string|max:255',
                'company_name' => 'required|string|max:255',
                'employment_type' => 'required|string|max:30',
                'apply_url' => 'nullable|url|max:255',
                'deadline' => 'nullable|date',
                'is_active' => 'required|boolean',
            ], [
                'title.required' => 'Posisi / judul lowongan wajib diisi.',
                'company_name.required' => 'Nama perusahaan wajib diisi.',
                'apply_url.url' => 'Tautan lamaran harus berupa URL lengkap (https://...).',
            ]);

            $data = JobVacancy::find($request->id) ?? new JobVacancy;
            $data->fill($request->only(['title', 'company_name', 'location', 'employment_type', 'salary_range', 'description', 'apply_url', 'deadline', 'is_active']));
            DB::transaction(fn () => $data->save());

            return response()->json(true);
        }

        if ($request->req === 'delete') {
            JobVacancy::findOrFail($request->id)->delete();

            return response()->json(true);
        }

        abort(404);
    }
}
