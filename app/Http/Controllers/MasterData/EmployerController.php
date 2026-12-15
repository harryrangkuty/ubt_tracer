<?php

namespace App\Http\Controllers\MasterData;

use App\Http\Controllers\AuthController;
use App\Models\MasterData\Employer;
use App\Models\Tracer\Response;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class EmployerController extends AuthController
{
    public function __invoke(Request $request)
    {
        $title = 'Pengguna Lulusan (Instansi)';
        $vue = "<employer-page :title='" . json_encode($title) . "' />";

        return response()->view('layouts.antd', compact('vue', 'title'));
    }

    public function read(Request $request)
    {
        if ($request->req === 'table') {
            $data = Employer::query()
                ->with(['creator', 'updater'])
                ->withCount(['responses as surveys_count' => fn ($q) => $q->where('status', 'submitted')])
                ->withAvg(['responses as avg_score' => fn ($q) => $q->where('status', 'submitted')], 'employer_score')
                ->when($request->is_partner !== null && $request->is_partner !== '', fn ($q) => $q->where('is_partner', (bool) $request->is_partner))
                ->when($request->search, fn ($q) => $q->where(fn ($w) => $w
                    ->where('company_name', 'like', "%{$request->search}%")
                    ->orWhere('contact_name', 'like', "%{$request->search}%")
                    ->orWhere('city', 'like', "%{$request->search}%")))
                ->orderBy('company_name')
                ->paginate($this->per_page());

            return response()->json(['models' => $data]);
        }

        if ($request->req === 'detail') {
            $employer = Employer::findOrFail($request->id);
            $responses = Response::where('employer_id', $employer->id)->where('target', 'employer')
                ->with(['alumni:id,nim,name,study_program_id', 'alumni.studyProgram:id,name,level', 'period:id,name'])
                ->latest('id')->get();

            return response()->json(['model' => $employer, 'responses' => $responses]);
        }

        abort(404);
    }

    public function write(Request $request)
    {
        if ($request->req === 'write') {
            $this->validate($request, [
                'company_name' => 'required|string|max:255',
                'email' => 'nullable|email|max:150',
                'phone' => 'nullable|string|max:30',
                'website' => 'nullable|string|max:255',
                'is_partner' => 'required|boolean',
            ], [
                'company_name.required' => 'Nama instansi wajib diisi.',
                'email.email' => 'Format email tidak valid.',
            ]);

            $data = Employer::find($request->id) ?? new Employer;
            $data->fill($request->only([
                'company_name', 'company_type', 'sector', 'scale', 'address', 'city', 'province', 'website',
                'contact_name', 'contact_position', 'email', 'phone', 'is_partner', 'notes',
            ]));
            DB::transaction(fn () => $data->save());

            return response()->json(true);
        }

        if ($request->req === 'delete') {
            $data = Employer::find($request->id);
            if (! $data) {
                return response()->json(['message' => 'Data tidak ditemukan'], 404);
            }
            $data->delete();

            return response()->json(true);
        }

        abort(404);
    }
}
