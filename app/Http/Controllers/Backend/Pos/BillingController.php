<?php

namespace App\Http\Controllers\Backend\Pos;

use App\Enums\SubscriptionStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\Pos\Store\BillingRequest;
use App\Models\Plan;
use App\Models\Subscription;
use App\Support\ActivityRecorder;
use App\Support\Tenancy\TenantContext;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;

/**
 * Langganan toko: paket saat ini, pilihan paket, riwayat, dan pengajuan
 * perpanjangan yang dikonfirmasi manual oleh Superadmin.
 */
class BillingController extends Controller
{
    public function __construct(private readonly TenantContext $context) {}

    public function index(): View
    {
        $tenant = $this->context->require()->load('plan');

        $subscriptions = Subscription::query()
            ->where('tenant_id', $tenant->id)
            ->with(['plan:id,name', 'requester:id,name'])
            ->latest('id')
            ->get();

        return view('backend.pos.billing.index', [
            'tenant' => $tenant,
            'plans' => Plan::query()->active()->get(),
            'subscriptions' => $subscriptions,
            'pending' => $subscriptions->firstWhere('status', SubscriptionStatus::Pending),
            'periods' => BillingRequest::PERIODS,
            'methods' => BillingRequest::METHODS,
        ]);
    }

    public function store(BillingRequest $request): RedirectResponse
    {
        $tenant = $this->context->require();

        $hasPending = Subscription::query()
            ->where('tenant_id', $tenant->id)
            ->where('status', SubscriptionStatus::Pending)
            ->exists();

        if ($hasPending) {
            return redirect()->route('pos.billing.index')
                ->with('error', 'Masih ada pengajuan yang menunggu konfirmasi. Tunggu sampai diproses sebelum mengajukan lagi.');
        }

        $plan = Plan::query()->findOrFail($request->validated('plan_id'));
        $months = (int) $request->validated('period_months');

        $subscription = Subscription::create([
            'tenant_id' => $tenant->id,
            'plan_id' => $plan->id,
            'period_months' => $months,
            'amount' => $plan->price_monthly * $months,
            'status' => SubscriptionStatus::Pending,
            'payment_method' => $request->validated('payment_method'),
            'payment_reference' => $request->validated('payment_reference'),
            'notes' => $request->validated('notes'),
            'requested_by' => $request->user()->id,
        ]);

        ActivityRecorder::created('langganan', "Mengajukan paket {$plan->name} {$months} bulan untuk {$tenant->name}", [
            'plan' => $plan->code,
            'months' => $months,
            'amount' => $subscription->amount,
        ], $subscription);

        return redirect()->route('pos.billing.index')
            ->with('success', 'Pengajuan terkirim. Kami akan mengonfirmasi setelah pembayaran diterima.');
    }
}
