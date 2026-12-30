<?php

namespace App\Http\Controllers\Backend\Pos;

use App\Http\Controllers\Controller;
use App\Http\Requests\Pos\Master\DiningTableRequest;
use App\Models\DiningTable;
use App\Support\ActivityRecorder;
use Illuminate\Contracts\View\View;
use Illuminate\Http\JsonResponse;
use Yajra\DataTables\Facades\DataTables;

/**
 * Meja di area makan: kode, area, kapasitas. CRUD lewat modal.
 */
class DiningTableController extends Controller
{
    public function index(): View
    {
        $tables = DiningTable::query()->get(['id', 'area', 'capacity', 'is_active']);
        $busy = DiningTable::query()->whereHas('orders', fn ($q) => $q->running())->count();

        return view('backend.pos.tables.index', [
            'stats' => [
                'total' => $tables->count(),
                'active' => $tables->where('is_active', true)->count(),
                'seats' => (int) $tables->where('is_active', true)->sum('capacity'),
                'busy' => $busy,
            ],
            'areas' => $tables->pluck('area')->filter()->unique()->sort()->values(),
        ]);
    }

    public function data(): JsonResponse
    {
        $query = DiningTable::query()
            ->select('dining_tables.*')
            ->withCount(['orders as running_orders_count' => fn ($q) => $q->running()]);

        return DataTables::eloquent($query)
            ->editColumn('is_active', fn (DiningTable $t) => view('backend.pos.partials.status-badge', ['active' => $t->is_active])->render())
            ->addColumn('action', fn (DiningTable $t) => view('backend.pos.partials.row-actions', [
                'canManage' => auth()->user()->can('table.manage'),
                'editUrl' => route('pos.tables.update', $t),
                'deleteUrl' => route('pos.tables.destroy', $t),
                'name' => 'meja ' . $t->code,
                'row' => $t->only(['code', 'area', 'capacity', 'is_active']),
            ])->render())
            ->rawColumns(['is_active', 'action'])
            ->toJson();
    }

    public function store(DiningTableRequest $request): JsonResponse
    {
        $table = DiningTable::create($request->safe()->only(['code', 'area', 'capacity']) + ['is_active' => $request->boolean('is_active', true)]);
        ActivityRecorder::created('meja', "Menambah meja {$table->code}", $table->only(['code', 'area', 'capacity']), $table);

        return response()->json(['status' => 'success', 'message' => 'Meja ditambahkan.']);
    }

    public function update(DiningTableRequest $request, DiningTable $table): JsonResponse
    {
        $old = $table->only(['code', 'area', 'capacity', 'is_active']);
        $table->update($request->safe()->only(['code', 'area', 'capacity']) + ['is_active' => $request->boolean('is_active')]);
        ActivityRecorder::updated('meja', "Mengubah meja {$table->code}", $old, $table->only(array_keys($old)), $table);

        return response()->json(['status' => 'success', 'message' => 'Meja diperbarui.']);
    }

    public function destroy(DiningTable $table): JsonResponse
    {
        abort_unless(auth()->user()->can('table.manage'), 403);

        if ($table->orders()->running()->exists()) {
            return response()->json([
                'status' => 'error',
                'message' => "Meja {$table->code} masih dipakai pesanan yang berjalan. Selesaikan pesanannya dulu.",
            ], 422);
        }

        $table->delete();
        ActivityRecorder::deleted('meja', "Menghapus meja {$table->code}", $table->only(['code', 'area', 'capacity']), $table);

        return response()->json(['status' => 'success', 'message' => 'Meja dihapus.']);
    }
}
