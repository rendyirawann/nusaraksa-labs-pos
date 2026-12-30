<?php

namespace App\Http\Controllers\Backend\Pos;

use App\Enums\StockMovementType;
use App\Http\Controllers\Controller;
use App\Http\Requests\Pos\Master\StockMovementRequest;
use App\Models\Ingredient;
use App\Models\StockMovement;
use App\Services\Pos\StockService;
use App\Support\ActivityRecorder;
use Illuminate\Contracts\View\View;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Yajra\DataTables\Facades\DataTables;

/**
 * Kartu stok bahan: riwayat mutasi + pencatatan manual lewat StockService.
 */
class StockMovementController extends Controller
{
    public function index(): View
    {
        $today = StockMovement::query()->where('created_at', '>=', now()->startOfDay());

        return view('backend.pos.stock-movements.index', [
            'ingredients' => Ingredient::query()->orderBy('name')->get(),
            'allTypes' => StockMovementType::options(),
            'movementTypes' => StockMovementRequest::typeOptions(),
            'stats' => [
                'today' => (clone $today)->count(),
                'purchases' => (int) round((float) (clone $today)->where('type', StockMovementType::Purchase)->sum(DB::raw('quantity * COALESCE(unit_cost, 0)'))),
                'waste' => (clone $today)->where('type', StockMovementType::Waste)->count(),
                'low' => Ingredient::query()->where('is_active', true)->lowStock()->count(),
            ],
        ]);
    }

    public function data(Request $request): JsonResponse
    {
        $query = StockMovement::query()
            ->with(['ingredient:id,name,unit', 'user:id,name'])
            ->select('stock_movements.*');

        if ($request->filled('ingredient_id')) {
            $query->where('stock_movements.ingredient_id', (int) $request->input('ingredient_id'));
        }
        if ($request->filled('type') && StockMovementType::tryFrom((string) $request->input('type'))) {
            $query->where('stock_movements.type', $request->input('type'));
        }
        if ($from = $this->date($request->input('date_from'))) {
            $query->where('stock_movements.created_at', '>=', $from->startOfDay());
        }
        if ($to = $this->date($request->input('date_to'))) {
            $query->where('stock_movements.created_at', '<=', $to->endOfDay());
        }

        return DataTables::eloquent($query)
            ->filterColumn('notes', function ($q, string $keyword) {
                $like = '%' . mb_strtolower($keyword) . '%';
                $q->where(fn ($w) => $w->whereRaw('LOWER(stock_movements.notes) LIKE ?', [$like])
                    ->orWhereHas('ingredient', fn ($i) => $i->whereRaw('LOWER(name) LIKE ?', [$like])));
            })
            ->addColumn('ingredient_name', fn (StockMovement $m) => $m->ingredient?->name)
            ->addColumn('unit', fn (StockMovement $m) => $m->ingredient?->unit)
            ->addColumn('type_label', fn (StockMovement $m) => $m->type->label())
            ->addColumn('user_name', fn (StockMovement $m) => $m->user?->name)
            ->addColumn('date', fn (StockMovement $m) => $m->created_at?->translatedFormat('d M Y'))
            ->addColumn('time', fn (StockMovement $m) => $m->created_at?->format('H:i'))
            ->toJson();
    }

    public function store(StockMovementRequest $request, StockService $stock): JsonResponse
    {
        $type = StockMovementType::from($request->validated('type'));

        $movement = DB::transaction(function () use ($request, $stock, $type) {
            // Kunci baris bahan agar dua pencatatan bersamaan tidak saling menimpa stok.
            $ingredient = Ingredient::query()->lockForUpdate()->findOrFail($request->validated('ingredient_id'));
            $unitCost = $request->validated('unit_cost');

            return $stock->record(
                $ingredient,
                $type,
                (float) $request->validated('quantity'),
                $unitCost === null ? null : (float) $unitCost,
                $request->user(),
                $request->validated('notes'),
            );
        });

        $movement->load('ingredient');
        $ingredient = $movement->ingredient;

        ActivityRecorder::created('stok', "Mencatat {$type->label()} {$ingredient->name}", [
            'ingredient' => $ingredient->name,
            'type' => $type->value,
            'quantity' => (float) $movement->quantity,
            'unit_cost' => $movement->unit_cost === null ? null : (float) $movement->unit_cost,
            'stock_after' => (float) $movement->stock_after,
        ], $movement);

        return response()->json([
            'status' => 'success',
            'message' => 'Stok ' . $ingredient->name . ' sekarang ' . $this->number((float) $movement->stock_after) . ' ' . $ingredient->unit . '.',
            'ingredient_id' => $ingredient->id,
            'stock' => (float) $movement->stock_after,
        ]);
    }

    private function date(mixed $value): ?Carbon
    {
        if (! is_string($value) || ! preg_match('/^\d{4}-\d{2}-\d{2}$/', $value)) {
            return null;
        }

        try {
            return Carbon::createFromFormat('Y-m-d', $value);
        } catch (\Throwable) {
            return null;
        }
    }

    private function number(float $value): string
    {
        return rtrim(rtrim(number_format($value, 3, ',', '.'), '0'), ',');
    }
}
