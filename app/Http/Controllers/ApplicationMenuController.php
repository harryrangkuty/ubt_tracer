<?php

namespace App\Http\Controllers;

use App\Models\ApplicationMenu;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Spatie\Permission\Models\Permission;

class ApplicationMenuController extends AuthController
{
    public function __invoke(Request $request)
    {
        $constant = [
            'permissions' => Permission::select('id', 'name')->get(),
            'parentMenus' => ApplicationMenu::select('id', 'title')->get(),
        ];
        $title = 'Manajemen Menu Aplikasi';

        $vue = "<application-menu-page :title='".json_encode($title)."' :constant='".json_encode($constant)."' />";

        return response()->view('layouts.antd', compact('vue', 'title'));
    }

    public function read(Request $request)
    {
        if ($request->req === 'table') {
            $query = ApplicationMenu::with(['parent', 'permissions']);

            if ($request->search) {
                $query->where('title', 'like', "%{$request->search}%");
            }

            $data = $query->paginate($this->per_page());

            return response()->json(['models' => $data]);
        } elseif ($request->req == 'sort' || $request->req == 'tree') {

            $menus = ApplicationMenu::with('permissions', 'parent')
                ->orderBy('parent_id')
                ->orderBy('order')
                ->get();

            return response()->json($menus);
        }
    }

    public function write(Request $request)
    {
        $reqType = $request->req;
        if ($reqType === 'write') {
            $this->validate($request, [
                'title' => 'required|string|max:255',
                'type' => 'required|string|max:255',
                'key' => 'nullable|string|max:100|unique:application_menus,key,'.$request->id,
                'url' => 'nullable|string|max:255',
                'icon' => 'nullable|string|max:255',
                'order' => 'nullable|integer',
                'is_active' => 'required|boolean',
            ]);

            $isNew = ! $request->id;
            $menu = ApplicationMenu::find($request->id) ?? new ApplicationMenu;
            $menu->fill($request->only([
                'type', 'parent_id', 'key', 'title', 'url', 'icon', 'order', 'is_active',
            ]));
            $menu->save();

            $idsToSync = [];

            // Generate CRUD permissions automatically
            // Convert "/" in menu key to "." for Spatie permission naming.
            //
            // Example:
            // procurements/report/monitoring
            // becomes:
            // procurements.report.monitoring
            //
            if (
                filter_var($request->auto_crud, FILTER_VALIDATE_BOOLEAN) &&
                $menu->key
            ) {
                $permissionKey = trim($menu->key);

                // Normalize "/" to "."
                $permissionKey = str_replace('/', '.', $permissionKey);

                // Normalize multiple dots
                $permissionKey = preg_replace('/\.{2,}/', '.', $permissionKey);

                // Remove dots from beginning/end
                $permissionKey = trim($permissionKey, '.');

                // Normalize to lowercase
                $permissionKey = strtolower($permissionKey);

                $crudSuffixes = [
                    'view',
                    'create',
                    'update',
                    'delete',
                ];

                foreach ($crudSuffixes as $suffix) {
                    $permName = $permissionKey.'.'.$suffix;

                    $newPerm = Permission::firstOrCreate(
                        [
                            'name' => $permName,
                            'guard_name' => 'web',
                        ]
                    );

                    $idsToSync[] = $newPerm->id;
                }
            }

            // Handle explicitly provided permissions (including custom tags)
            if (isset($request->permissions) && is_array($request->permissions)) {
                foreach ($request->permissions as $perm) {
                    if (! is_numeric($perm)) {
                        $newPerm = \Spatie\Permission\Models\Permission::firstOrCreate(['name' => trim($perm), 'guard_name' => 'web']);
                        if (! in_array($newPerm->id, $idsToSync)) {
                            $idsToSync[] = $newPerm->id;
                        }
                    } else {
                        if (! in_array($perm, $idsToSync)) {
                            $idsToSync[] = $perm;
                        }
                    }
                }
            }

            if (! empty($idsToSync) || isset($request->permissions)) {
                // If it's empty but they sent an empty array, it means they cleared it
                $menu->permissions()->sync($idsToSync);
            }

            return response()->json($menu->load('permissions'));
        } elseif ($reqType === 'delete') {
            $menu = ApplicationMenu::find($request->id);
            if (! $menu) {
                return response()->json(['status' => 'error', 'message' => 'Data tidak ditemukan'], 404);
            }

            $menu->delete();

            return response()->json(['status' => 'success', 'action' => 'delete', 'data' => $menu]);
        } elseif ($reqType === 'restore') {
            $menu = ApplicationMenu::onlyTrashed()->find($request->id);
            if (! $menu) {
                return response()->json(['status' => 'error', 'message' => 'Data tidak ditemukan'], 404);
            }

            $menu->restore();

            return response()->json(['status' => 'success', 'action' => 'restore', 'data' => $menu]);
        } elseif ($reqType === 'reorder') {

            $this->validate($request, [
                'menus' => 'required|array',
                'menus.*.id' => 'required|exists:application_menus,id',
                'menus.*.order' => 'required|integer|min:1',
                'menus.*.parent_id' => 'nullable|exists:application_menus,id',
            ]);

            DB::transaction(function () use ($request) {

                foreach ($request->menus as $menu) {

                    ApplicationMenu::where('id', $menu['id'])->update([
                        'parent_id' => $menu['parent_id'],
                        'order' => $menu['order'],
                    ]);

                }

            });

            return response()->json([
                'status' => 'success',
                'message' => 'Urutan menu berhasil diperbarui',
            ]);
        } elseif ($reqType === 'attach_permissions') {
            $this->validate($request, [
                'menu_id' => 'required|exists:application_menus,id',
                'permissions' => 'required|array',
            ]);

            $menu = ApplicationMenu::find($request->menu_id);
            $idsToAttach = [];

            foreach ($request->permissions as $perm) {
                // If it's not a numeric ID, it means it's a new custom string typed by the user
                if (! is_numeric($perm)) {
                    // Create the new permission if it doesn't exist
                    $newPerm = \Spatie\Permission\Models\Permission::firstOrCreate(['name' => trim($perm), 'guard_name' => 'web']);
                    $idsToAttach[] = $newPerm->id;
                } else {
                    $idsToAttach[] = $perm;
                }
            }

            $menu->permissions()->syncWithoutDetaching($idsToAttach);

            return response()->json(['status' => 'success', 'message' => 'Permissions attached']);
        } elseif ($reqType === 'detach_permission') {
            $this->validate($request, [
                'menu_id' => 'required|exists:application_menus,id',
                'permission_ids' => 'required|array',
                'permission_ids.*' => 'exists:permissions,id',
            ]);

            $menu = ApplicationMenu::find($request->menu_id);
            $menu->permissions()->detach($request->permission_ids);

            return response()->json(['status' => 'success', 'message' => 'Permission detached']);
        } elseif ($reqType === 'create_permission') {
            $this->validate($request, [
                'menu_id' => 'required|exists:application_menus,id',
                'name' => 'required|string|unique:permissions,name',
            ]);

            $permission = Permission::create(['name' => $request->name]);

            $menu = ApplicationMenu::find($request->menu_id);
            $menu->permissions()->syncWithoutDetaching([$permission->id]);

            return response()->json(['status' => 'success', 'permission' => $permission]);
        }
    }
}
