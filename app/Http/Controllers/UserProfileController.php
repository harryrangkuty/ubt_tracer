<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Spatie\Permission\Models\Role;

class UserProfileController extends AuthController
{
    public function __invoke(Request $request)
    {
        $title = 'Akun Saya';

        $vue = "<user-profile-page :title='" . json_encode($title) . "' />";

        return response()->view('layouts.antd', compact('vue', 'title'));
    }

    public function read(Request $request)
    {
        if ($request->req == 'user_data') {
            $user = auth()->user()->load(['roles:id,name', 'faculty:id,name', 'studyProgram:id,name,level']);

            return response()->json(['models' => $user]);
        }
    }

    public function write(Request $request)
    {
        if ($request->req === 'switch_role') {
            $user = auth()->user();
            $role = Role::find($request->role_id);

            if (! $role || ! $user->hasRole($role->name)) {
                return response()->json(['message' => 'Role tidak dimiliki user.'], 422);
            }

            $user->active_role_id = $role->id;
            $user->save();

            return response()->json(true);
        }
    }
}
