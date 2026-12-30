<?php

namespace App\Http\Controllers\Backend\Pos;

use App\Enums\OrderStatus;
use App\Enums\OrderType;
use App\Enums\PaymentMethod;
use App\Enums\PaymentStatus;
use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Models\User;
use App\Support\PosBadge;
use App\Support\Tenancy\TenantContext;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Yajra\DataTables\Facades\DataTables;

/**
 * Riwayat pesanan toko: daftar + filter, detail pesanan, dan struk cetak.
 */
class OrderController extends Controller
{
    public function __construct(private readonly TenantContext $context) {}

    public function index(): View
    {
        return view('backend.pos.orders.index', [
            'statuses' => OrderStatus::options(),
            'paymentStatuses' => PaymentStatus::options(),
            'methods' => PaymentMethod::options(),
            'types' => OrderType::options(),
            'cashiers' => User::query()->where('tenant_id', $this->context->id())->orderBy('name')->pluck('name', 'id'),
            'defaultFrom' => today()->subDays(6)->toDateString(),
            'defaultTo' => today()->toDateString(),
        ]);
    }

    /** Data tabel (server-side) + ringkasan sesuai filter aktif. */
    public function data(Request $request): JsonResponse
    {
        $request->validate([
            'date_from' => ['nullable', 'date_format:Y-m-d'],
            'date_to' => ['nullable', 'date_format:Y-m-d'],
        ]);

        $query = $this->filtered($request)
            ->with(['cashier:id,name', 'diningTable:id,code', 'customer:id,name'])
            ->select('orders.*');

        $summary = $this->summary($this->filtered($request));

        return DataTables::eloquent($query)
            ->filter(function (Builder $q) use ($request) {
                $keyword = mb_strtolower(trim((string) $request->input('search.value')));

                if ($keyword === '') {
                    return;
                }

                $like = '%' . str_replace(['%', '_'], ['\%', '\_'], $keyword) . '%';
                $q->where(function (Builder $w) use ($like, $keyword) {
                    $w->whereRaw('LOWER(orders.invoice_no) LIKE ?', [$like])
                        ->orWhereRaw('LOWER(orders.customer_name) LIKE ?', [$like])
                        ->orWhereHas('customer', fn (Builder $c) => $c->whereRaw('LOWER(name) LIKE ?', [$like]));

                    if (ctype_digit(ltrim($keyword, '#'))) {
                        $w->orWhere('orders.queue_number', (int) ltrim($keyword, '#'));
                    }
                });
            })
            ->addColumn('invoice', fn (Order $o) => '<a href="' . e(route('pos.orders.show', $o)) . '" class="fw-semibold text-gray-900 text-hover-primary">' . e($o->invoice_no) . '</a>')
            ->addColumn('queue', fn (Order $o) => '<span class="badge badge-light-primary pos-num">#' . $o->queue_number . '</span>')
            ->addColumn('time', fn (Order $o) => '<div class="text-gray-800">' . e($o->created_at->translatedFormat('d M Y')) . '</div><div class="text-muted fs-7">' . e($o->created_at->format('H.i')) . '</div>')
            ->addColumn('customer', function (Order $o) {
                $name = $o->customer_name ?: $o->customer?->name;
                $html = '<div class="text-gray-800">' . e($name ?: 'Tamu') . '</div>';
                if ($o->diningTable) {
                    $html .= '<div class="text-muted fs-7">Meja ' . e($o->diningTable->code) . '</div>';
                }

                return $html;
            })
            ->addColumn('type', fn (Order $o) => e($o->order_type?->label() ?? '-'))
            ->addColumn('status_badge', fn (Order $o) => PosBadge::order($o->status))
            ->addColumn('payment', fn (Order $o) => PosBadge::payment($o->payment_status)
                . ($o->payment_method ? '<div class="text-muted fs-7 mt-1">' . e($o->payment_method->label()) . '</div>' : ''))
            ->addColumn('total_fmt', fn (Order $o) => '<span class="fw-semibold pos-money">' . PosBadge::rupiah($o->total) . '</span>')
            ->addColumn('cashier_name', fn (Order $o) => e($o->cashier?->name ?? '-'))
            ->addColumn('action', fn (Order $o) => '<a href="' . e(route('pos.orders.show', $o)) . '" class="btn btn-icon btn-sm btn-light btn-active-light-primary" title="Lihat detail" aria-label="Lihat detail ' . e($o->invoice_no) . '"><i class="ki-outline ki-eye fs-5"></i></a>')
            ->with('summary', $summary)
            ->rawColumns(['invoice', 'queue', 'time', 'customer', 'status_badge', 'payment', 'total_fmt', 'action'])
            ->toJson();
    }

    public function show(Order $order): View
    {
        $order->load(['items', 'cashier:id,name', 'shift:id,opened_at,user_id', 'customer:id,name,phone', 'diningTable:id,code,area', 'promo:id,code,name']);

        return view('backend.pos.orders.show', [
            'order' => $order,
            'methods' => PaymentMethod::options(),
            'canPay' => auth()->user()->can('order.pay'),
            'canVoid' => auth()->user()->can('order.void'),
        ]);
    }

    /** Struk thermal siap cetak (?w=58|80, ?print=1 untuk langsung cetak). */
    public function receipt(Request $request, Order $order): View
    {
        $order->load(['items', 'cashier:id,name', 'diningTable:id,code', 'customer:id,name']);
        $width = (int) $request->query('w', 58) === 80 ? 80 : 58;

        return view('backend.pos.orders.receipt', [
            'order' => $order,
            'tenant' => $this->context->require(),
            'width' => $width,
            'autoPrint' => $request->boolean('print'),
        ]);
    }

    /** Query pesanan sesuai filter halaman (tanpa pencarian teks). */
    private function filtered(Request $request): Builder
    {
        $from = $request->filled('date_from') ? Carbon::parse($request->input('date_from')) : today()->subDays(6);
        $to = $request->filled('date_to') ? Carbon::parse($request->input('date_to')) : today();

        if ($from->gt($to)) {
            [$from, $to] = [$to, $from];
        }

        $query = Order::query()->betweenDates($from->toDateString(), $to->toDateString());

        if ($status = OrderStatus::tryFrom((string) $request->input('status'))) {
            $query->where('orders.status', $status);
        }

        if ($payment = PaymentStatus::tryFrom((string) $request->input('payment_status'))) {
            $query->where('orders.payment_status', $payment);
        }

        if ($method = PaymentMethod::tryFrom((string) $request->input('payment_method'))) {
            $query->where('orders.payment_method', $method);
        }

        if ($type = OrderType::tryFrom((string) $request->input('order_type'))) {
            $query->where('orders.order_type', $type);
        }

        if ($request->filled('cashier')) {
            $query->where('orders.user_id', (string) $request->input('cashier'));
        }

        return $query;
    }

    /** @return array{orders:int, revenue:string, unpaid:int, cancelled:int} */
    private function summary(Builder $query): array
    {
        $row = $query->toBase()
            ->selectRaw('COUNT(*) as orders')
            ->selectRaw("COALESCE(SUM(CASE WHEN payment_status = 'paid' THEN total ELSE 0 END), 0) as revenue")
            ->selectRaw("SUM(CASE WHEN payment_status = 'unpaid' AND status <> 'cancelled' THEN 1 ELSE 0 END) as unpaid")
            ->selectRaw("SUM(CASE WHEN status = 'cancelled' THEN 1 ELSE 0 END) as cancelled")
            ->first();

        return [
            'orders' => (int) ($row->orders ?? 0),
            'revenue' => PosBadge::rupiah((int) ($row->revenue ?? 0)),
            'unpaid' => (int) ($row->unpaid ?? 0),
            'cancelled' => (int) ($row->cancelled ?? 0),
        ];
    }
}
