<?php

namespace App\Http\Controllers\MasterData;

use App\Http\Controllers\AuthController;
use App\Models\MasterData\Employer;
use App\Models\MasterData\EmployerContact;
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
                ->with(['creator', 'updater', 'contacts'])
                ->withCount(['responses as surveys_count' => fn ($q) => $q->where('status', 'submitted')])
                ->withAvg(['responses as avg_score' => fn ($q) => $q->where('status', 'submitted')], 'employer_score')
                ->when($request->is_partner !== null && $request->is_partner !== '', fn ($q) => $q->where('is_partner', (bool) $request->is_partner))
                ->when($request->search, fn ($q) => $q->where(fn ($w) => $w
                    ->where('company_name', 'like', "%{$request->search}%")
                    ->orWhere('contact_name', 'like', "%{$request->search}%")
                    ->orWhereHas('contacts', fn ($c) => $c->where('name', 'like', "%{$request->search}%")->orWhere('field', 'like', "%{$request->search}%"))
                    ->orWhere('city', 'like', "%{$request->search}%")))
                ->orderBy('company_name')
                ->paginate($this->per_page());

            return response()->json(['models' => $data]);
        }

        if ($request->req === 'detail') {
            $employer = Employer::with('contacts')->findOrFail($request->id);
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
                'contacts' => 'nullable|array|max:20',
                'contacts.*.name' => 'required|string|max:255',
                'contacts.*.email' => 'nullable|email|max:150',
                'contacts.*.phone' => 'nullable|string|max:30',
                'contacts.*.position' => 'nullable|string|max:255',
                'contacts.*.field' => 'nullable|string|max:255',
            ], [
                'contacts.*.name.required' => 'Nama contact person wajib diisi.',
                'contacts.*.email.email' => 'Format email contact person tidak valid.',
                'company_name.required' => 'Nama instansi wajib diisi.',
                'email.email' => 'Format email tidak valid.',
            ]);

            $data = Employer::find($request->id) ?? new Employer;
            $data->fill($request->only([
                'company_name', 'company_type', 'sector', 'scale', 'address', 'city', 'province', 'website',
                'contact_name', 'contact_position', 'email', 'phone', 'is_partner', 'notes',
            ]));
            DB::transaction(function () use ($data, $request) {
                $data->save();
                if ($request->has('contacts')) {
                    $this->syncContacts($data, (array) $request->contacts);
                }
            });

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

    /**
     * Simpan daftar contact person. Contact person utama (is_primary, atau yang pertama) juga disalin ke
     * kolom contact_name / email / phone instansi agar laporan & fitur lama tetap berjalan.
     */
    protected function syncContacts(Employer $employer, array $contacts): void
    {
        $keep = [];
        $hasPrimary = collect($contacts)->contains(fn ($c) => ! empty($c['is_primary']));
        foreach (array_values($contacts) as $i => $c) {
            $attrs = [
                'name' => trim((string) $c['name']),
                'position' => $c['position'] ?? null,
                'field' => $c['field'] ?? null,
                'email' => $c['email'] ?? null,
                'phone' => $c['phone'] ?? null,
                'is_primary' => $hasPrimary ? ! empty($c['is_primary']) : $i === 0,
            ];
            $row = ! empty($c['id']) ? EmployerContact::where('employer_id', $employer->id)->find($c['id']) : null;
            if ($row) {
                $row->update($attrs);
            } else {
                $row = $employer->contacts()->create($attrs);
            }
            $keep[] = $row->id;
        }
        EmployerContact::where('employer_id', $employer->id)->whereNotIn('id', $keep)->delete();

        // hanya satu yang utama
        $primary = EmployerContact::where('employer_id', $employer->id)->where('is_primary', true)->orderBy('id')->first();
        if ($primary) {
            EmployerContact::where('employer_id', $employer->id)->where('id', '!=', $primary->id)->update(['is_primary' => false]);
            $employer->update([
                'contact_name' => $primary->name, 'contact_position' => $primary->position,
                'email' => $primary->email, 'phone' => $primary->phone,
            ]);
        } else {
            $employer->update(['contact_name' => null, 'contact_position' => null]);
        }
    }
}
