<?php

namespace App\Http\Controllers\MasterData;

use App\Http\Controllers\AuthController;
use App\Models\Unit;
use App\Services\UnitSyncService;
use Illuminate\Http\Request;

/**
 * Unit SI-DARA (sama seperti SIAKAD). Data dikelola di SI-DARA; di sini hanya ditampilkan
 * dan disinkron, lalu diturunkan menjadi Fakultas & Program Studi.
 */
class UnitController extends AuthController
{
    public function __invoke(Request $request)
    {
        $title = 'Unit SI-DARA';
        $constant = [
            'TYPES' => Unit::getTypes(),
            'SIDARA_URL' => config('services.sidara.url'),
            'LAST_SYNC' => Unit::max('updated_at'),
            'COUNT' => [
                'total' => Unit::count(),
                'fakultas' => Unit::where('is_fakultas', true)->count(),
                'prodi' => Unit::where('is_prodi', true)->count(),
                'satker' => Unit::where('is_satker', true)->count(),
            ],
        ];
        $vue = "<unit-page :title='" . json_encode($title) . "' :constant='" . e(json_encode($constant)) . "' />";

        return response()->view('layouts.antd', compact('vue', 'title'));
    }

    public function read(Request $request)
    {
        if ($request->req === 'table') {
            $data = Unit::query()
                ->with(['parentUnit:id,code,name', 'faculty:id,unit_id,code,name', 'studyProgram:id,unit_id,code,name,level'])
                ->when($request->search, fn ($q) => $q->where(fn ($w) => $w->where('name', 'like', "%{$request->search}%")->orWhere('code', 'like', "%{$request->search}%")))
                ->when($request->unit_type, fn ($q) => $q->where('type', $request->unit_type))
                ->when($request->flag === 'fakultas', fn ($q) => $q->where('is_fakultas', true))
                ->when($request->flag === 'prodi', fn ($q) => $q->where('is_prodi', true))
                ->when($request->flag === 'satker', fn ($q) => $q->where('is_satker', true))
                ->orderBy('id')
                ->paginate($this->per_page());

            return response()->json(['models' => $data]);
        }

        abort(404);
    }

    public function write(Request $request, UnitSyncService $service)
    {
        if ($request->req === 'sync') {
            $user = $request->user();
            if (! $user->hasRole('superadmin') && ! $user->can('unit.sync')) {
                return response()->json(['message' => 'Anda tidak memiliki izin sinkron unit.'], 403);
            }

            try {
                $stat = $service->sync();
            } catch (\Throwable $e) {
                return response()->json(['message' => 'Gagal mengambil unit dari SI-DARA: ' . $e->getMessage()], 502);
            }

            return response()->json([
                'message' => "Sinkron selesai: {$stat['units']} unit, {$stat['faculties']} fakultas, {$stat['study_programs']} prodi.",
                'stat' => $stat,
            ]);
        }

        abort(404);
    }
}
