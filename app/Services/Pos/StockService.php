<?php

namespace App\Services\Pos;

use App\Enums\StockMovementType;
use App\Models\Ingredient;
use App\Models\Order;
use App\Models\Product;
use App\Models\StockMovement;
use App\Models\User;
use Illuminate\Validation\ValidationException;

/**
 * Pergerakan stok: stok produk (bila dilacak) dan bahan baku sesuai resep.
 */
class StockService
{
    /**
     * Kurangi stok untuk pesanan baru. Dipanggil di dalam transaksi pesanan.
     *
     * @param  array<int, array{product: Product, quantity: int}>  $lines
     */
    public function deductForOrder(Order $order, array $lines): void
    {
        foreach ($lines as $line) {
            $product = $line['product'];
            $qty = $line['quantity'];

            if ($product->track_stock) {
                $product->decrement('stock', $qty);
            }

            foreach ($product->ingredients as $ingredient) {
                $this->move($ingredient, StockMovementType::Sale, -1 * (float) $ingredient->pivot->quantity * $qty, null, $order->user_id, $order->id, 'Pesanan ' . $order->invoice_no);
            }
        }
    }

    /** Kembalikan stok dari pesanan yang dibatalkan. */
    public function restoreForOrder(Order $order): void
    {
        $order->loadMissing('items.product.ingredients');

        foreach ($order->items as $item) {
            $product = $item->product;

            if ($product === null) {
                continue;
            }

            if ($product->track_stock) {
                $product->increment('stock', $item->quantity);
            }
        }

        // Pakai mutasi yang benar-benar tercatat, bukan resep saat ini (bisa sudah berubah).
        $movements = StockMovement::query()
            ->where('order_id', $order->id)
            ->where('type', StockMovementType::Sale)
            ->with('ingredient')
            ->get();

        foreach ($movements as $movement) {
            if ($movement->ingredient !== null) {
                $this->move($movement->ingredient, StockMovementType::Return, abs((float) $movement->quantity), null, $order->user_id, $order->id, 'Batal ' . $order->invoice_no);
            }
        }
    }

    /**
     * Catat mutasi manual dari halaman stok.
     *
     * Pembelian memperbarui harga rata-rata tertimbang. Penyesuaian (opname)
     * menerima jumlah hasil hitung fisik, bukan selisihnya.
     *
     * @throws ValidationException
     */
    public function record(Ingredient $ingredient, StockMovementType $type, float $quantity, ?float $unitCost, ?User $user, ?string $notes): StockMovement
    {
        $current = (float) $ingredient->stock;

        $delta = match ($type) {
            StockMovementType::Purchase, StockMovementType::Return => abs($quantity),
            StockMovementType::Usage, StockMovementType::Waste, StockMovementType::Sale => -1 * abs($quantity),
            StockMovementType::Adjustment => $quantity - $current,
        };

        if ($delta < 0 && $type !== StockMovementType::Adjustment && $current + $delta < 0) {
            throw ValidationException::withMessages([
                'quantity' => 'Stok tidak cukup. Sisa stok ' . rtrim(rtrim(number_format($current, 3, ',', '.'), '0'), ',') . ' ' . $ingredient->unit . '.',
            ]);
        }

        if ($type === StockMovementType::Purchase && $unitCost !== null) {
            $newStock = $current + $delta;
            $average = $newStock > 0
                ? (($current * (float) $ingredient->cost_per_unit) + ($delta * $unitCost)) / $newStock
                : $unitCost;
            $ingredient->cost_per_unit = round($average, 2);
        }

        return $this->move($ingredient, $type, $delta, $unitCost, $user?->id, null, $notes);
    }

    private function move(Ingredient $ingredient, StockMovementType $type, float $delta, ?float $unitCost, ?string $userId, ?int $orderId, ?string $notes): StockMovement
    {
        $ingredient->stock = round((float) $ingredient->stock + $delta, 3);
        $ingredient->save();

        return StockMovement::create([
            'tenant_id' => $ingredient->tenant_id,
            'ingredient_id' => $ingredient->id,
            'user_id' => $userId,
            'type' => $type,
            'quantity' => round($delta, 3),
            'unit_cost' => $unitCost,
            'stock_after' => $ingredient->stock,
            'order_id' => $orderId,
            'notes' => $notes,
        ]);
    }
}
