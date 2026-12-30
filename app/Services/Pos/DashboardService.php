<?php

namespace App\Services\Pos;

use App\Enums\SubscriptionStatus;
use App\Enums\TenantStatus;
use App\Models\DailySalesTarget;
use App\Models\Ingredient;
use App\Models\Order;
use App\Models\Subscription;
use App\Models\Tenant;

/**
 * Menyiapkan data dashboard toko dan dashboard platform (Superadmin).
 */
class DashboardService
{
    public function __construct(private readonly ReportService $reports) {}

    /** @return array<string, mixed> */
    public function store(Tenant $tenant): array
    {
        $today = today()->toDateString();
        $yesterday = today()->subDay()->toDateString();
        $from14 = today()->subDays(13)->toDateString();
        $from7 = today()->subDays(6)->toDateString();

        $summary = $this->reports->summary($today, $today);
        $previous = $this->reports->summary($yesterday, $yesterday);
        $target = (int) DailySalesTarget::query()->whereDate('date', $today)->value('target_amount');

        return [
            'tenant' => $tenant->loadMissing('plan'),
            'summary' => $summary,
            'previous' => $previous,
            'target' => $target,
            'targetPercent' => $target > 0 ? min(100, (int) floor($summary['revenue'] * 100 / $target)) : null,
            'series' => $this->reports->daily($from14, $today),
            'hourly' => $this->reports->hourly($today, $today),
            'topProducts' => $this->reports->products($from7, $today, 5),
            'methods' => $this->reports->paymentMethods($today, $today),
            'runningCount' => Order::query()->running()->count(),
            'lowStock' => $tenant->hasModule('inventory')
                ? Ingredient::query()->lowStock()->orderBy('name')->limit(6)->get()
                : collect(),
            'recentOrders' => Order::query()->with('diningTable:id,code')->latest('id')->limit(8)->get(),
        ];
    }

    /** @return array<string, mixed> */
    public function platform(): array
    {
        $tenants = Tenant::query();

        $activeTenants = Tenant::query()->where('status', TenantStatus::Active)->with('plan:id,price_monthly')->get();

        return [
            'counts' => [
                'total' => (clone $tenants)->count(),
                'active' => $activeTenants->count(),
                'trial' => Tenant::query()->where('status', TenantStatus::Trial)->count(),
                'expired' => Tenant::query()->whereIn('status', [TenantStatus::Expired, TenantStatus::Suspended])->count(),
                'new30' => Tenant::query()->where('created_at', '>=', now()->subDays(30))->count(),
            ],
            'mrr' => (int) $activeTenants->sum(fn (Tenant $t) => $t->plan?->price_monthly ?? 0),
            'gmvToday' => (int) Order::query()->revenue()->whereDate('created_at', today())->sum('total'),
            'ordersToday' => Order::query()->revenue()->whereDate('created_at', today())->count(),
            'pending' => Subscription::query()->with(['tenant:id,name,code', 'plan:id,name'])
                ->where('status', SubscriptionStatus::Pending)->latest('id')->limit(6)->get(),
            'expiring' => Tenant::query()->with('plan:id,name')
                ->where(function ($q) {
                    $q->where(fn ($w) => $w->where('status', TenantStatus::Trial)->whereBetween('trial_ends_at', [now(), now()->addDays(7)]))
                        ->orWhere(fn ($w) => $w->where('status', TenantStatus::Active)->whereBetween('subscription_ends_at', [now(), now()->addDays(7)]));
                })
                ->orderByRaw('COALESCE(subscription_ends_at, trial_ends_at)')
                ->limit(8)->get(),
            'latestTenants' => Tenant::query()->with('plan:id,name')->latest('id')->limit(6)->get(),
        ];
    }
}
