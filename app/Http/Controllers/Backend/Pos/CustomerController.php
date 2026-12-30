<?php

namespace App\Http\Controllers\Backend\Pos;

use App\Http\Controllers\Controller;
use App\Http\Requests\Pos\Master\CustomerRequest;
use App\Models\Customer;
use App\Support\ActivityRecorder;
use Illuminate\Contracts\View\View;
use Illuminate\Http\JsonResponse;
use Yajra\DataTables\Facades\DataTables;

/**
 * Data pelanggan toko beserta ringkasan belanjanya.
 */
class CustomerController extends Controller
{
    public function index(): View
    {
        $stats = Customer::query()
            ->selectRaw('COUNT(*) as total')
            ->selectRaw('COALESCE(SUM(total_spent), 0) as spent')
            ->selectRaw('COALESCE(SUM(total_orders), 0) as orders')
            ->first();

        return view('backend.pos.customers.index', [
            'stats' => [
                'total' => (int) $stats?->total,
                'active' => Customer::query()->where('last_order_at', '>=', now()->subDays(30))->count(),
                'new' => Customer::query()->where('created_at', '>=', now()->startOfMonth())->count(),
                'average' => (int) $stats?->orders > 0 ? intdiv((int) $stats->spent, (int) $stats->orders) : 0,
            ],
        ]);
    }

    public function data(): JsonResponse
    {
        $canManage = auth()->user()->can('customer.manage');

        return DataTables::eloquent(Customer::query()->select('customers.*'))
            ->filterColumn('name', function ($query, string $keyword) {
                $like = '%' . mb_strtolower($keyword) . '%';
                $query->where(fn ($q) => $q->whereRaw('LOWER(name) LIKE ?', [$like])
                    ->orWhere('phone', 'like', '%' . preg_replace('/[\s().-]/', '', $keyword) . '%')
                    ->orWhereRaw('LOWER(email) LIKE ?', [$like]));
            })
            ->addColumn('last_order_human', fn (Customer $c) => $c->last_order_at?->diffForHumans())
            ->editColumn('last_order_at', fn (Customer $c) => $c->last_order_at?->translatedFormat('d M Y H:i'))
            ->addColumn('action', fn (Customer $c) => view('backend.pos.partials.row-actions', [
                'canManage' => $canManage,
                'editUrl' => route('pos.customers.update', $c),
                'deleteUrl' => route('pos.customers.destroy', $c),
                'name' => $c->name,
                'row' => $c->only(['name', 'phone', 'email', 'notes']),
            ])->render())
            ->rawColumns(['action'])
            ->toJson();
    }

    public function store(CustomerRequest $request): JsonResponse
    {
        $customer = Customer::create($request->validated());
        ActivityRecorder::created('pelanggan', "Menambah pelanggan {$customer->name}", $customer->only(['name', 'phone', 'email']), $customer);

        return response()->json(['status' => 'success', 'message' => 'Pelanggan ditambahkan.']);
    }

    public function update(CustomerRequest $request, Customer $customer): JsonResponse
    {
        $old = $customer->only(['name', 'phone', 'email', 'notes']);
        $customer->update($request->validated());
        ActivityRecorder::updated('pelanggan', "Mengubah pelanggan {$customer->name}", $old, $customer->only(array_keys($old)), $customer);

        return response()->json(['status' => 'success', 'message' => 'Data pelanggan diperbarui.']);
    }

    public function destroy(Customer $customer): JsonResponse
    {
        abort_unless(auth()->user()->can('customer.manage'), 403);

        // Pesanan lama tetap ada (customer_id jadi kosong), nama di struk tidak berubah.
        $customer->delete();
        ActivityRecorder::deleted('pelanggan', "Menghapus pelanggan {$customer->name}", $customer->only(['name', 'phone']), $customer);

        return response()->json(['status' => 'success', 'message' => 'Pelanggan dihapus.']);
    }
}
