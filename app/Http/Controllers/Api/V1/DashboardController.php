<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Requests\Pos\DateRangeRequest;
use App\Models\DailySalesTarget;
use App\Models\Ingredient;
use App\Models\Order;
use App\Services\Pos\ReportService;
use Illuminate\Http\JsonResponse;
use OpenApi\Attributes as OA;

/** Ringkasan dashboard & laporan untuk aplikasi. */
class DashboardController extends ApiController
{
    public function __construct(private readonly ReportService $reports) {}

    #[OA\Get(
        path: '/dashboard',
        summary: 'Ringkasan hari ini, target, 7 hari terakhir',
        security: [['sanctum' => []]],
        tags: ['Dashboard & laporan'],
        parameters: [new OA\Parameter(ref: '#/components/parameters/TenantHeader')],
        responses: [new OA\Response(response: 200, description: 'Ringkasan'), new OA\Response(response: 403, ref: '#/components/responses/Forbidden')],
    )]
    public function index(): JsonResponse
    {
        $today = today()->toDateString();
        $summary = $this->reports->summary($today, $today);
        $target = (int) DailySalesTarget::query()->whereDate('date', $today)->value('target_amount');
        $weekFrom = today()->subDays(6)->toDateString();

        return $this->ok([
            'today' => [
                'revenue' => $summary['revenue'],
                'orders' => $summary['orders'],
                'avg_ticket' => $summary['average'],
                'items_sold' => $summary['items_sold'],
            ],
            'target' => [
                'amount' => $target,
                'achieved_percent' => $target > 0 ? (int) floor($summary['revenue'] * 100 / $target) : null,
            ],
            'running_orders' => Order::query()->running()->count(),
            'low_stock_count' => Ingredient::query()->lowStock()->count(),
            'series' => array_map(fn (array $d) => ['date' => $d['date'], 'revenue' => $d['revenue'], 'orders' => $d['orders']], $this->reports->daily($weekFrom, $today)),
            'top_products' => array_map(fn (array $p) => ['name' => $p['name'], 'quantity' => $p['quantity'], 'revenue' => $p['revenue']], $this->reports->products($weekFrom, $today, 5)),
            'payment_methods' => $this->methods($today, $today),
        ]);
    }

    #[OA\Get(
        path: '/reports/sales',
        summary: 'Laporan penjualan dalam rentang tanggal',
        security: [['sanctum' => []]],
        tags: ['Dashboard & laporan'],
        parameters: [
            new OA\Parameter(ref: '#/components/parameters/TenantHeader'),
            new OA\Parameter(name: 'date_from', in: 'query', schema: new OA\Schema(type: 'string', format: 'date')),
            new OA\Parameter(name: 'date_to', in: 'query', schema: new OA\Schema(type: 'string', format: 'date')),
        ],
        responses: [new OA\Response(response: 200, description: '{summary, daily, payment_methods, hourly}')],
    )]
    public function sales(DateRangeRequest $request): JsonResponse
    {
        [$from, $to] = $request->range();

        return $this->ok([
            'range' => ['from' => substr($from, 0, 10), 'to' => substr($to, 0, 10)],
            'summary' => $this->reports->summary($from, $to),
            'daily' => $this->reports->daily($from, $to),
            'payment_methods' => $this->methods($from, $to),
            'hourly' => collect($this->reports->hourly($from, $to))->map(fn (int $orders, int $hour) => ['hour' => $hour, 'orders' => $orders])->values(),
        ]);
    }

    #[OA\Get(
        path: '/reports/items',
        summary: 'Penjualan per produk',
        security: [['sanctum' => []]],
        tags: ['Dashboard & laporan'],
        parameters: [
            new OA\Parameter(ref: '#/components/parameters/TenantHeader'),
            new OA\Parameter(name: 'date_from', in: 'query', schema: new OA\Schema(type: 'string', format: 'date')),
            new OA\Parameter(name: 'date_to', in: 'query', schema: new OA\Schema(type: 'string', format: 'date')),
        ],
        responses: [new OA\Response(response: 200, description: '[{product_id, name, quantity, revenue, cost, profit}]')],
    )]
    public function items(DateRangeRequest $request): JsonResponse
    {
        [$from, $to] = $request->range();

        return $this->ok(array_map(fn (array $p) => [
            'product_id' => $p['product_id'],
            'name' => $p['name'],
            'quantity' => $p['quantity'],
            'revenue' => $p['revenue'],
            'cost' => $p['cogs'],
            'profit' => $p['revenue'] - $p['cogs'],
        ], $this->reports->products($from, $to)));
    }

    /** @return list<array{method:string, label:string, total:int, count:int}> */
    private function methods(string $from, string $to): array
    {
        return array_map(fn (array $m) => [
            'method' => $m['method'],
            'label' => $m['label'],
            'total' => $m['amount'],
            'count' => $m['orders'],
        ], $this->reports->paymentMethods($from, $to));
    }
}
