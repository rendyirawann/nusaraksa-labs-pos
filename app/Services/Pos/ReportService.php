<?php

namespace App\Services\Pos;

use App\Models\Expense;
use App\Models\Order;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

/**
 * Agregasi laporan penjualan untuk dashboard, halaman laporan, dan API.
 * Hanya pesanan lunas (tidak void) yang dihitung sebagai omzet.
 */
class ReportService
{
    /**
     * @return array{revenue:int, orders:int, average:int, discount:int, tax:int, service:int, items_sold:int, cogs:int, gross_profit:int, expenses:int, net_profit:int}
     */
    public function summary(string $from, string $to): array
    {
        $orders = Order::query()->revenue()->betweenDates($from, $to);

        $totals = (clone $orders)->selectRaw('COUNT(*) as orders, COALESCE(SUM(total),0) as revenue, COALESCE(SUM(discount),0) as discount, COALESCE(SUM(tax),0) as tax, COALESCE(SUM(service_charge),0) as service')->first();

        $items = DB::table('order_items')
            ->joinSub((clone $orders)->select('id'), 'o', 'o.id', '=', 'order_items.order_id')
            ->selectRaw('COALESCE(SUM(quantity),0) as qty, COALESCE(SUM(unit_cost * quantity),0) as cogs')
            ->first();

        $expenses = (int) Expense::query()
            ->whereDate('spent_at', '>=', $from)
            ->whereDate('spent_at', '<=', $to)
            ->sum('amount');

        $revenue = (int) $totals->revenue;
        $count = (int) $totals->orders;
        // Laba kotor dihitung dari penjualan bersih pajak (pajak bukan pendapatan toko).
        $net = $revenue - (int) $totals->tax;
        $cogs = (int) $items->cogs;

        return [
            'revenue' => $revenue,
            'orders' => $count,
            'average' => $count > 0 ? intdiv($revenue, $count) : 0,
            'discount' => (int) $totals->discount,
            'tax' => (int) $totals->tax,
            'service' => (int) $totals->service,
            'items_sold' => (int) $items->qty,
            'cogs' => $cogs,
            'gross_profit' => $net - $cogs,
            'expenses' => $expenses,
            'net_profit' => $net - $cogs - $expenses,
        ];
    }

    /**
     * Omzet per hari dalam rentang, termasuk hari tanpa penjualan (nilai 0).
     *
     * @return list<array{date:string, label:string, revenue:int, orders:int}>
     */
    public function daily(string $from, string $to): array
    {
        $rows = Order::query()->revenue()->betweenDates($from, $to)
            ->selectRaw('DATE(created_at) as day, COUNT(*) as orders, COALESCE(SUM(total),0) as revenue')
            ->groupByRaw('DATE(created_at)')
            ->get()
            ->keyBy(fn ($r) => Carbon::parse($r->day)->toDateString());

        $series = [];

        for ($d = Carbon::parse($from); $d->lte(Carbon::parse($to)); $d->addDay()) {
            $row = $rows->get($d->toDateString());
            $series[] = [
                'date' => $d->toDateString(),
                'label' => $d->translatedFormat('d M'),
                'revenue' => (int) ($row->revenue ?? 0),
                'orders' => (int) ($row->orders ?? 0),
            ];
        }

        return $series;
    }

    /**
     * Penjualan per produk, diurutkan dari omzet terbesar.
     *
     * @return list<array{product_id:int|null, name:string, quantity:int, revenue:int, cogs:int}>
     */
    public function products(string $from, string $to, ?int $limit = null): array
    {
        $query = DB::table('order_items')
            ->joinSub(Order::query()->revenue()->betweenDates($from, $to)->select('id'), 'o', 'o.id', '=', 'order_items.order_id')
            ->selectRaw('order_items.product_id, order_items.product_name as name, SUM(order_items.quantity) as quantity, SUM(order_items.subtotal) as revenue, SUM(order_items.unit_cost * order_items.quantity) as cogs')
            ->groupBy('order_items.product_id', 'order_items.product_name')
            ->orderByDesc('revenue');

        if ($limit !== null) {
            $query->limit($limit);
        }

        return $query->get()->map(fn ($r) => [
            'product_id' => $r->product_id !== null ? (int) $r->product_id : null,
            'name' => (string) $r->name,
            'quantity' => (int) $r->quantity,
            'revenue' => (int) $r->revenue,
            'cogs' => (int) $r->cogs,
        ])->all();
    }

    /**
     * Omzet per metode pembayaran.
     *
     * @return list<array{method:string, label:string, orders:int, amount:int}>
     */
    public function paymentMethods(string $from, string $to): array
    {
        return Order::query()->revenue()->betweenDates($from, $to)
            ->selectRaw('payment_method, COUNT(*) as orders, COALESCE(SUM(total),0) as amount')
            ->groupBy('payment_method')
            ->orderByDesc('amount')
            ->get()
            ->map(fn ($r) => [
                'method' => $r->payment_method?->value ?? '-',
                'label' => $r->payment_method?->label() ?? '-',
                'orders' => (int) $r->orders,
                'amount' => (int) $r->amount,
            ])->all();
    }

    /**
     * Jumlah pesanan per jam (untuk melihat jam sibuk).
     *
     * @return array<int, int> jam (0-23) => jumlah pesanan
     */
    public function hourly(string $from, string $to): array
    {
        // SQLite (dipakai test) tidak punya EXTRACT.
        $hourExpr = DB::connection()->getDriverName() === 'sqlite'
            ? "CAST(strftime('%H', created_at) AS INTEGER)"
            : 'EXTRACT(HOUR FROM created_at)';

        $rows = Order::query()->revenue()->betweenDates($from, $to)
            ->selectRaw("{$hourExpr} as hour, COUNT(*) as orders")
            ->groupByRaw($hourExpr)
            ->pluck('orders', 'hour');

        $hours = [];

        for ($h = 0; $h < 24; $h++) {
            $hours[$h] = (int) ($rows[$h] ?? $rows[(string) $h] ?? $rows[$h . '.0'] ?? 0);
        }

        return $hours;
    }
}
