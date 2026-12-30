<?php

namespace App\Http\Controllers\Backend\Platform;

use App\Enums\BusinessType;
use App\Enums\Module;
use App\Enums\SubscriptionStatus;
use App\Enums\TenantStatus;
use App\Http\Controllers\Backend\Concerns\RespondsToForms;
use App\Http\Controllers\Controller;
use App\Http\Requests\Platform\TenantActivateRequest;
use App\Http\Requests\Platform\TenantStoreRequest;
use App\Http\Requests\Platform\TenantUpdateRequest;
use App\Models\Order;
use App\Models\Plan;
use App\Models\Subscription;
use App\Models\Tenant;
use App\Models\User;
use App\Services\Pos\ReportService;
use App\Services\TenantService;
use App\Support\ActivityRecorder;
use App\Support\PosBadge;
use App\Support\Tenancy\TenantContext;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Yajra\DataTables\Facades\DataTables;

/**
 * Panel platform: daftar toko pelanggan, pendaftaran toko baru, detail,
 * aktivasi langganan, pembekuan, dan mode "operasikan toko".
 */
class TenantController extends Controller
{
    use RespondsToForms;

    public function __construct(
        private readonly TenantService $tenants,
        private readonly TenantContext $context,
    ) {}

    public function index(): View
    {
        return view('backend.platform.tenants.index', [
            'plans' => Plan::query()->orderBy('sort_order')->get(['id', 'name', 'is_active']),
            'statuses' => TenantStatus::options(),
            'businessTypes' => BusinessType::options(),
            'counts' => [
                'total' => Tenant::query()->count(),
                'active' => Tenant::query()->where('status', TenantStatus::Active)->count(),
                'trial' => Tenant::query()->where('status', TenantStatus::Trial)->count(),
                'inactive' => Tenant::query()->whereIn('status', [TenantStatus::Expired, TenantStatus::Suspended])->count(),
            ],
        ]);
    }

    public function data(Request $request): JsonResponse
    {
        $query = Tenant::query()
            ->select('tenants.*')
            ->with('plan:id,name')
            ->withCount('users')
            ->addSelect(['orders_today' => Order::query()->withoutGlobalScopes()
                ->selectRaw('COUNT(*)')
                ->whereColumn('orders.tenant_id', 'tenants.id')
                ->where('orders.created_at', '>=', today()),
            ]);

        if ($status = TenantStatus::tryFrom((string) $request->input('status'))) {
            $query->where('tenants.status', $status);
        }

        if ($request->filled('plan_id')) {
            $query->where('tenants.plan_id', (int) $request->input('plan_id'));
        }

        if ($request->input('expiring') === '1') {
            $query->where(function (Builder $q) {
                $q->where(fn (Builder $w) => $w->where('status', TenantStatus::Trial)->whereBetween('trial_ends_at', [now(), now()->addDays(7)]))
                    ->orWhere(fn (Builder $w) => $w->where('status', TenantStatus::Active)->whereBetween('subscription_ends_at', [now(), now()->addDays(7)]));
            });
        }

        return DataTables::eloquent($query)
            ->filter(function (Builder $q) use ($request) {
                $keyword = mb_strtolower(trim((string) $request->input('search.value')));
                if ($keyword !== '') {
                    $like = '%' . $keyword . '%';
                    $q->where(fn (Builder $w) => $w->whereRaw('LOWER(tenants.name) LIKE ?', [$like])
                        ->orWhereRaw('LOWER(tenants.code) LIKE ?', [$like])
                        ->orWhereRaw('LOWER(tenants.city) LIKE ?', [$like])
                        ->orWhereRaw('LOWER(tenants.email) LIKE ?', [$like]));
                }
            })
            ->addColumn('store', fn (Tenant $t) => '<a href="' . e(route('platform.tenants.show', $t)) . '" class="fw-semibold text-gray-900 text-hover-primary">' . e($t->name) . '</a>'
                . '<div class="text-muted fs-7"><span class="pos-num">' . e($t->code) . '</span> &middot; ' . e($t->business_type?->label() ?? '-') . '</div>')
            ->editColumn('city', fn (Tenant $t) => e($t->city ?: '-'))
            ->addColumn('plan_name', fn (Tenant $t) => e($t->plan?->name ?? '-'))
            ->addColumn('status_badge', fn (Tenant $t) => PosBadge::tenant($t->status))
            ->addColumn('ends', function (Tenant $t) {
                $ends = $t->accessEndsAt();
                if ($ends === null) {
                    return '<span class="text-muted">–</span>';
                }
                $days = $t->daysLeft();
                $class = $ends->isPast() ? 'text-danger' : ($days <= 7 ? 'text-warning' : 'text-muted');

                return '<div>' . e($ends->translatedFormat('d M Y')) . '</div><div class="fs-7 ' . $class . '">' . ($ends->isPast() ? 'Sudah lewat' : e($days . ' hari lagi')) . '</div>';
            })
            ->addColumn('orders_today_fmt', fn (Tenant $t) => number_format((int) $t->orders_today, 0, ',', '.'))
            ->addColumn('action', fn (Tenant $t) => '<a href="' . e(route('platform.tenants.show', $t)) . '" class="btn btn-sm btn-light btn-active-light-primary">Kelola</a>')
            ->rawColumns(['store', 'status_badge', 'ends', 'action'])
            ->toJson();
    }

    public function store(TenantStoreRequest $request): JsonResponse
    {
        $data = $request->validated();

        $tenant = $this->tenants->register([
            'name' => $data['name'],
            'business_type' => $data['business_type'],
            'phone' => $data['phone'] ?? null,
            'city' => $data['city'] ?? null,
            'plan_id' => $data['plan_id'] ?? null,
        ], [
            'name' => $data['owner_name'],
            'email' => $data['owner_email'],
            'password' => $data['owner_password'],
        ]);

        return response()->json([
            'status' => 'success',
            'message' => "Toko {$tenant->name} terdaftar dengan kode {$tenant->code}. Masa coba " . TenantService::TRIAL_DAYS . ' hari.',
            'redirect' => route('platform.tenants.show', $tenant),
        ]);
    }

    public function show(Tenant $tenant): View
    {
        $tenant->load('plan');

        $staff = User::query()->where('tenant_id', $tenant->id)->with('roles:id,name')->orderBy('name')->get();
        $subscriptions = Subscription::query()->where('tenant_id', $tenant->id)
            ->with(['plan:id,name', 'requester:id,name'])->latest('id')->get();

        // Laporan dihitung di dalam konteks toko ini, lalu konteks dikembalikan.
        $from = today()->subDays(29)->toDateString();
        $to = today()->toDateString();
        $this->context->set($tenant);
        try {
            $reports = app(ReportService::class);
            $summary = $reports->summary($from, $to);
            $daily = $reports->daily($from, $to);
        } finally {
            $this->context->forget();
        }

        return view('backend.platform.tenants.show', [
            'tenant' => $tenant,
            'staff' => $staff,
            'subscriptions' => $subscriptions,
            'summary' => $summary,
            'daily' => $daily,
            'plans' => Plan::query()->orderBy('sort_order')->get(),
            'businessTypes' => BusinessType::options(),
            'operating' => (int) session('pos_tenant_id') === $tenant->id,
            'pendingCount' => $subscriptions->where('status', SubscriptionStatus::Pending)->count(),
        ]);
    }

    public function update(TenantUpdateRequest $request, Tenant $tenant): JsonResponse
    {
        $data = $request->validated();

        if ($tenant->status !== TenantStatus::Trial) {
            unset($data['trial_ends_at']);
        } elseif (! empty($data['trial_ends_at'])) {
            $data['trial_ends_at'] = Carbon::parse($data['trial_ends_at'])->endOfDay();
        } else {
            unset($data['trial_ends_at']);
        }

        $before = $tenant->only(array_keys($data));
        $tenant->update($data);
        $changes = $tenant->getChanges();
        unset($changes['updated_at']);

        if ($changes !== []) {
            ActivityRecorder::updated('tenant', "Mengubah data toko {$tenant->name}", array_intersect_key($before, $changes), $changes, $tenant);
        }

        return response()->json(['status' => 'success', 'message' => 'Data toko diperbarui.']);
    }

    /** Hapus (soft delete) toko. Wajib mengetik ulang kode toko. */
    public function destroy(Request $request, Tenant $tenant): JsonResponse
    {
        abort_unless($request->user()->isSuperadmin(), 403);

        $request->validate(['confirm_code' => ['required', 'string']], [], ['confirm_code' => 'kode toko']);

        if (strtoupper(trim((string) $request->input('confirm_code'))) !== strtoupper($tenant->code)) {
            return response()->json([
                'status' => 'error',
                'message' => 'Kode toko tidak cocok.',
                'errors' => ['confirm_code' => ['Ketik kode toko persis: ' . $tenant->code]],
            ], 422);
        }

        DB::transaction(function () use ($tenant) {
            $userIds = User::query()->where('tenant_id', $tenant->id)->pluck('id');
            DB::table('personal_access_tokens')->where('tokenable_type', User::class)->whereIn('tokenable_id', $userIds)->delete();
            $tenant->delete();
        });

        if ((int) session('pos_tenant_id') === $tenant->id) {
            session()->forget('pos_tenant_id');
        }

        ActivityRecorder::deleted('tenant', "Menghapus toko {$tenant->name}", $tenant->only(['code', 'name']), $tenant);

        return response()->json([
            'status' => 'success',
            'message' => "Toko {$tenant->name} dihapus.",
            'redirect' => route('platform.tenants.index'),
        ]);
    }

    /** Masuk ke panel toko sebagai Superadmin. */
    public function operate(Request $request, Tenant $tenant): RedirectResponse
    {
        $request->session()->put('pos_tenant_id', $tenant->id);
        ActivityRecorder::log('tenant', "Mengoperasikan toko {$tenant->name}", ['code' => $tenant->code], $tenant);

        $tenant->loadMissing('plan');
        $target = $tenant->hasModule(Module::Cashier) ? 'pos.cashier' : 'pos.store.edit';

        return redirect()->route($target)->with('info', "Anda sekarang mengoperasikan {$tenant->name}.");
    }

    /** Keluar dari mode operasikan toko. */
    public function leave(Request $request): RedirectResponse
    {
        $tenantId = $request->session()->pull('pos_tenant_id');

        if ($tenantId && ($tenant = Tenant::withTrashed()->find($tenantId))) {
            ActivityRecorder::log('tenant', "Selesai mengoperasikan toko {$tenant->name}", ['code' => $tenant->code], $tenant);
        }

        return redirect()->route('platform.tenants.index')->with('success', 'Kembali ke panel platform.');
    }

    /** Aktifkan / perpanjang langganan langsung (mis. pembayaran di luar sistem). */
    public function activate(TenantActivateRequest $request, Tenant $tenant): JsonResponse|RedirectResponse
    {
        $plan = Plan::query()->findOrFail($request->validated('plan_id'));
        $months = (int) $request->validated('months');

        $subscription = new Subscription([
            'tenant_id' => $tenant->id,
            'amount' => $request->filled('amount') ? (int) $request->validated('amount') : $plan->price_monthly * $months,
            'payment_method' => $request->validated('payment_method'),
            'payment_reference' => $request->validated('payment_reference'),
            'notes' => $request->validated('notes'),
            'requested_by' => $request->user()->id,
        ]);

        $subscription = $this->tenants->activate($tenant, $plan, $months, $subscription, $request->user());

        return $this->done($request, "Langganan {$tenant->name} aktif sampai " . $subscription->ends_at->translatedFormat('d M Y') . '.');
    }

    /** Bekukan atau aktifkan kembali toko. */
    public function status(Request $request, Tenant $tenant): JsonResponse|RedirectResponse
    {
        $request->validate(['action' => ['required', 'in:suspend,reactivate']]);
        $before = $tenant->status;

        if ($request->input('action') === 'suspend') {
            $tenant->forceFill(['status' => TenantStatus::Suspended])->save();
            $message = "Toko {$tenant->name} dibekukan. Staf toko tidak bisa bertransaksi.";
        } else {
            $status = match (true) {
                $tenant->subscription_ends_at?->isFuture() === true => TenantStatus::Active,
                $tenant->trial_ends_at?->isFuture() === true => TenantStatus::Trial,
                default => TenantStatus::Expired,
            };
            $tenant->forceFill(['status' => $status])->save();
            $message = "Toko {$tenant->name} diaktifkan kembali dengan status " . mb_strtolower($status->label()) . '.';
        }

        ActivityRecorder::updated('tenant', "Mengubah status toko {$tenant->name}", ['status' => $before?->value], ['status' => $tenant->status->value], $tenant);

        return $this->done($request, $message);
    }
}
