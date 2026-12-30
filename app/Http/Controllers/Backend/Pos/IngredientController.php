<?php

namespace App\Http\Controllers\Backend\Pos;

use App\Enums\StockMovementType;
use App\Http\Controllers\Controller;
use App\Http\Requests\Pos\Master\IngredientRequest;
use App\Http\Requests\Pos\Master\StockMovementRequest;
use App\Models\Ingredient;
use App\Services\Pos\StockService;
use App\Support\ActivityRecorder;
use Illuminate\Contracts\View\View;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\DB;
use Yajra\DataTables\Facades\DataTables;

/**
 * Bahan baku: nama, satuan, stok minimum, dan harga per satuan.
 * Stok tidak diubah di sini, hanya lewat mutasi stok (StockService).
 */
class IngredientController extends Controller
{
    /** Satuan yang umum dipakai; satuan lain boleh diketik sendiri. */
    public const UNITS = ['gram', 'kg', 'ml', 'liter', 'pcs', 'butir', 'lembar', 'bungkus', 'botol'];

    public function index(): View
    {
        $ingredients = Ingredient::query()->orderBy('name')->get();

        return view('backend.pos.ingredients.index', [
            'units' => collect(self::UNITS)->merge($ingredients->pluck('unit'))->unique()->values(),
            'ingredients' => $ingredients,
            'movementTypes' => StockMovementRequest::typeOptions(),
            'stats' => [
                'total' => $ingredients->count(),
                'active' => $ingredients->where('is_active', true)->count(),
                'low' => $ingredients->where('is_active', true)->filter->isLow()->count(),
                'value' => (int) round($ingredients->sum(fn (Ingredient $i) => max(0, (float) $i->stock) * (float) $i->cost_per_unit)),
            ],
        ]);
    }

    public function data(): JsonResponse
    {
        $canManage = auth()->user()->can('inventory.manage');

        $query = Ingredient::query()
            ->select('ingredients.*')
            ->selectRaw('(ingredients.stock * ingredients.cost_per_unit) as stock_value')
            ->withCount('products');

        return DataTables::eloquent($query)
            ->filterColumn('name', fn ($q, string $keyword) => $q->whereRaw('LOWER(ingredients.name) LIKE ?', ['%' . mb_strtolower($keyword) . '%']))
            ->orderColumn('stock_value', fn ($q, $dir) => $q->orderByRaw('(ingredients.stock * ingredients.cost_per_unit) ' . ($dir === 'desc' ? 'desc' : 'asc')))
            ->addColumn('is_low', fn (Ingredient $i) => $i->isLow())
            ->editColumn('stock_value', fn (Ingredient $i) => (int) round(max(0, (float) $i->stock) * (float) $i->cost_per_unit))
            ->addColumn('action', fn (Ingredient $i) => view('backend.pos.partials.row-actions', [
                'canManage' => $canManage,
                'extra' => view('backend.pos.ingredients.partials.record-button', ['ingredient' => $i])->render(),
                'editUrl' => route('pos.ingredients.update', $i),
                'deleteUrl' => route('pos.ingredients.destroy', $i),
                'name' => $i->name,
                'row' => [
                    'name' => $i->name,
                    'unit' => $i->unit,
                    'min_stock' => (float) $i->min_stock,
                    'cost_per_unit' => (float) $i->cost_per_unit,
                    'is_active' => $i->is_active,
                ],
            ])->render())
            ->rawColumns(['action'])
            ->toJson();
    }

    public function store(IngredientRequest $request, StockService $stock): JsonResponse
    {
        $ingredient = DB::transaction(function () use ($request, $stock) {
            $ingredient = Ingredient::create([
                'name' => $request->validated('name'),
                'unit' => $request->validated('unit'),
                'min_stock' => (float) ($request->validated('min_stock') ?? 0),
                'cost_per_unit' => (float) ($request->validated('cost_per_unit') ?? 0),
                'stock' => 0,
                'is_active' => $request->boolean('is_active', true),
            ]);

            $initial = (float) ($request->validated('initial_stock') ?? 0);
            if ($initial > 0) {
                $stock->record($ingredient, StockMovementType::Purchase, $initial, (float) $ingredient->cost_per_unit, $request->user(), 'Stok awal');
            }

            return $ingredient;
        });

        ActivityRecorder::created('bahan', "Menambah bahan {$ingredient->name}", $ingredient->only(['name', 'unit', 'stock', 'min_stock', 'cost_per_unit']), $ingredient);

        return response()->json(['status' => 'success', 'message' => 'Bahan ditambahkan.', 'ingredient' => $this->option($ingredient)]);
    }

    public function update(IngredientRequest $request, Ingredient $ingredient): JsonResponse
    {
        $old = $ingredient->only(['name', 'unit', 'min_stock', 'cost_per_unit', 'is_active']);
        // Field yang tidak dikirim tetap; yang dikosongkan dianggap 0.
        $ingredient->update([
            'name' => $request->validated('name'),
            'unit' => $request->validated('unit'),
            'min_stock' => $request->exists('min_stock') ? (float) ($request->validated('min_stock') ?? 0) : $ingredient->min_stock,
            'cost_per_unit' => $request->exists('cost_per_unit') ? (float) ($request->validated('cost_per_unit') ?? 0) : $ingredient->cost_per_unit,
            'is_active' => $request->boolean('is_active'),
        ]);
        ActivityRecorder::updated('bahan', "Mengubah bahan {$ingredient->name}", $old, $ingredient->only(array_keys($old)), $ingredient);

        return response()->json(['status' => 'success', 'message' => 'Bahan diperbarui.', 'ingredient' => $this->option($ingredient)]);
    }

    public function destroy(Ingredient $ingredient): JsonResponse
    {
        abort_unless(auth()->user()->can('inventory.manage'), 403);

        $used = $ingredient->products()->count();
        if ($used > 0) {
            return response()->json([
                'status' => 'error',
                'message' => "Bahan ini masih dipakai di resep {$used} produk. Keluarkan dari resep dulu atau nonaktifkan bahan.",
            ], 422);
        }

        $ingredient->delete();
        ActivityRecorder::deleted('bahan', "Menghapus bahan {$ingredient->name}", $ingredient->only(['name', 'unit', 'stock']), $ingredient);

        return response()->json(['status' => 'success', 'message' => 'Bahan dihapus.']);
    }

    /** @return array{id: int, name: string, unit: string} */
    private function option(Ingredient $ingredient): array
    {
        return ['id' => $ingredient->id, 'name' => $ingredient->name, 'unit' => $ingredient->unit];
    }
}
