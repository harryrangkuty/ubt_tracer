<?php

namespace App\Http\Controllers\Administrator;

use App\Http\Controllers\AuthController;
use App\Models\User;
use Illuminate\Http\Request;
// use App\Models\Role;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Spatie\Permission\Models\Role;
use Unirest\Request as Unirest;
use Carbon\Carbon;

class UserController extends AuthController
{
    public function __invoke(Request $request)
    {
        {
            $constant = [
                'ROLE' => Role::select('id', 'name')->get(),
                'FACULTIES' => \App\Models\MasterData\Faculty::orderBy('name')->get(['id', 'code', 'name']),
                'PRODIS' => \App\Models\MasterData\StudyProgram::orderBy('name')->get(['id', 'faculty_id', 'name', 'level']),
            ];

            $title = 'Manajemen Akun Pengguna';
            $vue = "<user-page :title='".json_encode($title)."' :constant='".e(json_encode($constant))."' />";
        }

        return response()->view('layouts.antd', compact('vue', 'title'));
    }

    public function read(Request $request)
    {
        if ($request->req == 'table') {
            $data = User::with(['faculty:id,code', 'studyProgram:id,name,level', 'roles' => function ($q) use ($request) {
                if ($request->roles) {
                    $q->whereIn('id', $request->roles);
                }
            }])
                ->withTrashed()
                ->where(function ($q) use ($request) {
                    if ($request->search) {
                        $q->where('users.name', 'like', "%{$request->search}%")
                            ->orWhere('identifier', 'like', "%$request->search%");
                    }
                })
                ->where(function ($q) use ($request) {
                    if ($request->status == 'aktif') {
                        $q->whereNull('deleted_at');
                    } else {
                        $q->whereNotNull('deleted_at');
                    }
                })
                ->when($request->roles, function ($q) use ($request) {
                    $q->whereHas('roles', function ($query) use ($request) {
                        $query->whereIn('id', $request->roles);
                    });
                })
                ->paginate($this->per_page());

            return response()->json(['models' => $data]);
        } elseif ($request->req == 'api') {

            $search = urldecode($request->name);

            $token = $_COOKIE['si-dara-token'] ?? null;

            if (! $token) {
                return response()->json(['error' => 'Unauthorized'], 401);
            }

            $headers = [
                'Authorization' => 'Bearer '.$token,
                'Accept' => 'application/json',
            ];

            $response = Unirest::get(rtrim(config('services.sidara.url'), '/') . '/api/users/search?query=' . urlencode($search), $headers);

            // UNTUK SELECT GROUP
            $grouped = collect(data_get($response, 'body.data'))->groupBy('unit_name');

            return response()->json($grouped);
        } elseif ($request->req == 'sync') {

            $token = $_COOKIE['si-dara-token'] ?? null;

            if (! $token) {
                return response()->json(['success' => false, 'message' => 'Unauthorized'], 401);
            }

            $response = Http::withToken($token)->get(
                rtrim(config('services.sidara.url'), '/') . '/api/users_with_profiles',
                [
                    'with_trashed' => 1,
                ]
            );

            if (! $response->successful()) {
                return response()->json(['success' => false, 'message' => 'Gagal ambil data API'], 500);
            }

            $apiUsers = $response->json('data');

            foreach ($apiUsers as $u) {

                $user = User::withTrashed()->where('sso_id', $u['id'])->first();

                if (! $user) {
                    continue;
                }

                $user->fill([
                    'identifier' => $u['identifier'],
                    'nik' => $u['nik'],
                    'name' => $u['name'],
                    'email' => $u['email'],
                    'unit_id' => $u['unit_id'] ?? null,
                    'photo' => $u['photo'] ?? null,
                ]);

                if ($u['deleted_at']) {
                    $user->deleted_at = Carbon::parse($u['deleted_at']);
                } else {
                    if ($user->trashed()) {
                        $user->restore();
                    }
                    $user->deleted_at = null;
                }

                $user->save();
            }

            return response()->json(['success' => true, 'message' => 'Sinkronisasi selesai']);
        } elseif ($request->req == 'detail') {
            $data = User::with(['roles'])->findOrFail($request->id);

            return response()->json([
                'model' => $data,
            ]);
        }
    }

    public function write(Request $request)
    {
        if ($request->req == 'write') {
            $this->validate(
                $request,
                [
                    'identifier' => 'required',
                    'sso_id' => 'required',
                    'type' => 'required',
                    'roles' => 'required',
                    'name' => 'required',
                    // 'email' => 'required',
                    'faculty_id' => 'nullable|exists:faculties,id',
                    'study_program_id' => 'nullable|exists:study_programs,id',
                ],
                [
                    'sso_id.required' => 'Pilih pengguna dari daftar pegawai.',
                    'roles.required' => 'Wajib pilih Role User',
                ],
            );

            DB::transaction(function () use ($request) {
                $data = User::find($request->id) ?? new User;

                $data->identifier = $request->identifier;
                $data->sso_id = $request->sso_id;
                $data->type = $request->type;
                $data->name = $request->name;
                $data->email = $request->email;
                $data->photo = $request->photo;
                $data->unit_id = $request->unit_id;
                // cakupan data (kaprodi / operator fakultas). Kosong = seluruh kampus
                $data->faculty_id = $request->faculty_id;
                $data->study_program_id = $request->study_program_id;
                $data->active_role_id = collect($request->roles)->last();
                $data->save();

                $data->syncRoles($request->roles);
            });

            return response()->json(true);
        } elseif ($request->req === 'delete') {
            $data = User::find($request->id);

            if (! $data) {
                return response()->json([
                    'status' => 'error',
                    'message' => 'Data tidak ditemukan',
                ], 404);
            }

            $data->delete();

            return response()->json([
                'status' => 'success',
                'action' => 'delete',
                'data' => $data,
            ]);
        } elseif ($request->req === 'restore') {
            $data = User::onlyTrashed()->find($request->id);

            if (! $data) {
                return response()->json([
                    'status' => 'error',
                    'message' => 'Data tidak ditemukan atau belum terhapus',
                ], 404);
            }

            $data->restore();

            return response()->json([
                'status' => 'success',
                'action' => 'restore',
                'data' => $data,
            ]);
        }
    }
}
