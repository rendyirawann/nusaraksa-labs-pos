<?php

namespace App\Http\Controllers\Backend\Platform;

use App\Enums\Module;
use App\Http\Controllers\Controller;
use App\Http\Requests\Platform\PlanRequest;
use App\Models\Plan;
use App\Models\Tenant;
use App\Support\ActivityRecorder;
use App\Support\PosBadge;
use Illuminate\Contracts\View\View;
use Illuminate\Http\JsonResponse;
use Yajra\DataTables\Facades\DataTables;

/**
 * Paket langganan SaaS (harga, kuota, modul yang dibuka).
 */
class PlanController extends Controller
{
    public function index(): View
    {
        return view('backend.platform.plans.index', [
            'modules' => Module::options(),
        ]);
    }

    public function data(): JsonResponse
    {
        $modules = Module::options();
        $query = Plan::query()
            ->select('plans.*')
            ->withCount(['tenants' => fn ($q) => $q->withTrashed()]);

        return DataTables::eloquent($query)
            ->addColumn('plan', fn (Plan $p) => '<div class="fw-semibold text-gray-900">' . e($p->name)
                . ($p->is_featured ? ' <span class="badge badge-light-warning ms-1">Unggulan</span>' : '') . '</div>'
                . '<div class="text-muted fs-7"><span class="pos-num">' . e($p->code) . '</span>' . ($p->tagline ? ' &middot; ' . e($p->tagline) : '') . '</div>')
            ->addColumn('price', fn (Plan $p) => $p->is_contact_only ? '<span class="badge badge-light-info">Hubungi kami</span>' : '<span class="fw-semibold">' . PosBadge::rupiah($p->price_monthly) . '</span>')
            ->addColumn('quota', fn (Plan $p) => '<div>' . ($p->max_users ? e($p->max_users) . ' staf' : 'Staf tanpa batas') . '</div><div class="text-muted fs-7">' . ($p->max_products ? e(number_format($p->max_products, 0, ',', '.')) . ' produk' : 'Produk tanpa batas') . '</div>')
            ->addColumn('modules_list', function (Plan $p) use ($modules) {
                $names = array_map(fn ($m) => $modules[$m] ?? $m, $p->modules ?? []);

                return '<span class="badge badge-light-primary" title="' . e(implode(', ', $names)) . '">' . count($names) . ' modul</span>';
            })
            ->addColumn('status', fn (Plan $p) => view('backend.pos.partials.status-badge', ['active' => $p->is_active])->render())
            ->addColumn('action', fn (Plan $p) => view('backend.pos.partials.row-actions', [
                'canManage' => true,
                'editUrl' => route('platform.plans.update', $p),
                'deleteUrl' => $p->tenants_count > 0 ? null : route('platform.plans.destroy', $p),
                'name' => $p->name,
                'row' => [
                    'code' => $p->code,
                    'name' => $p->name,
                    'tagline' => $p->tagline,
                    'price_monthly' => number_format($p->price_monthly, 0, ',', '.'),
                    'max_users' => $p->max_users,
                    'max_products' => $p->max_products,
                    'modules' => $p->modules ?? [],
                    'features_text' => implode("\n", $p->features ?? []),
                    'is_contact_only' => $p->is_contact_only,
                    'is_featured' => $p->is_featured,
                    'is_active' => $p->is_active,
                    'sort_order' => $p->sort_order,
                ],
            ])->render())
            ->rawColumns(['plan', 'price', 'quota', 'modules_list', 'status', 'action'])
            ->toJson();
    }

    public function store(PlanRequest $request): JsonResponse
    {
        $plan = Plan::create($this->payload($request));
        ActivityRecorder::created('paket', "Menambah paket {$plan->name}", $plan->only(['code', 'name', 'price_monthly']), $plan);

        return response()->json(['status' => 'success', 'message' => 'Paket ditambahkan.']);
    }

    public function update(PlanRequest $request, Plan $plan): JsonResponse
    {
        $data = $this->payload($request);
        $before = $plan->only(array_keys($data));
        $plan->update($data);
        $changes = $plan->getChanges();
        unset($changes['updated_at']);

        ActivityRecorder::updated('paket', "Mengubah paket {$plan->name}", array_intersect_key($before, $changes), $changes, $plan);

        return response()->json(['status' => 'success', 'message' => 'Paket diperbarui.']);
    }

    public function destroy(Plan $plan): JsonResponse
    {
        abort_unless(auth()->user()->isSuperadmin(), 403);

        if (Tenant::withTrashed()->where('plan_id', $plan->id)->exists()) {
            return response()->json([
                'status' => 'error',
                'message' => 'Paket masih dipakai toko. Nonaktifkan paket ini agar tidak bisa dipilih lagi.',
            ], 422);
        }

        $plan->delete();
        ActivityRecorder::deleted('paket', "Menghapus paket {$plan->name}", $plan->only(['code', 'name']), $plan);

        return response()->json(['status' => 'success', 'message' => 'Paket dihapus.']);
    }

    /** @return array<string, mixed> */
    private function payload(PlanRequest $request): array
    {
        $data = $request->validated();

        return [
            'code' => $data['code'],
            'name' => $data['name'],
            'tagline' => $data['tagline'] ?? null,
            'price_monthly' => (int) $data['price_monthly'],
            'max_users' => (int) $data['max_users'],
            'max_products' => (int) $data['max_products'],
            'modules' => array_values(array_unique($data['modules'])),
            'features' => $data['features'] ?? [],
            'is_contact_only' => $request->boolean('is_contact_only'),
            'is_featured' => $request->boolean('is_featured'),
            'is_active' => $request->boolean('is_active'),
            'sort_order' => (int) $data['sort_order'],
        ];
    }
}
