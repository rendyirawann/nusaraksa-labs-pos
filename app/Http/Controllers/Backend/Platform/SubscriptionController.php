<?php

namespace App\Http\Controllers\Backend\Platform;

use App\Enums\SubscriptionStatus;
use App\Http\Controllers\Controller;
use App\Models\Subscription;
use App\Services\TenantService;
use App\Support\ActivityRecorder;
use App\Support\PosBadge;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Yajra\DataTables\Facades\DataTables;

/**
 * Pengajuan langganan dari toko: disetujui (mengaktifkan paket) atau ditolak.
 */
class SubscriptionController extends Controller
{
    public function __construct(private readonly TenantService $tenants) {}

    public function index(): View
    {
        $counts = Subscription::query()
            ->selectRaw('status, COUNT(*) as total, COALESCE(SUM(amount), 0) as amount')
            ->groupBy('status')
            ->get()
            ->keyBy(fn ($r) => $r->status->value);

        return view('backend.platform.subscriptions.index', [
            'statuses' => SubscriptionStatus::options(),
            'counts' => $counts,
            'approvedThisMonth' => (int) Subscription::query()
                ->where('status', SubscriptionStatus::Active)
                ->where('approved_at', '>=', now()->startOfMonth())
                ->sum('amount'),
        ]);
    }

    public function data(Request $request): JsonResponse
    {
        $query = Subscription::query()
            ->with(['tenant' => fn ($q) => $q->withTrashed()->select('id', 'name', 'code', 'deleted_at'), 'plan:id,name', 'requester:id,name'])
            ->select('subscriptions.*');

        if ($status = SubscriptionStatus::tryFrom((string) $request->input('status'))) {
            $query->where('subscriptions.status', $status);
        }

        return DataTables::eloquent($query)
            ->filter(function (Builder $q) use ($request) {
                $keyword = mb_strtolower(trim((string) $request->input('search.value')));
                if ($keyword !== '') {
                    $like = '%' . $keyword . '%';
                    $q->where(fn (Builder $w) => $w
                        ->whereHas('tenant', fn (Builder $t) => $t->withTrashed()->whereRaw('LOWER(name) LIKE ?', [$like])->orWhereRaw('LOWER(code) LIKE ?', [$like]))
                        ->orWhereRaw('LOWER(subscriptions.payment_reference) LIKE ?', [$like]));
                }
            })
            ->addColumn('requested', fn (Subscription $s) => '<div>' . e($s->created_at->translatedFormat('d M Y')) . '</div><div class="text-muted fs-7">' . e($s->created_at->format('H.i')) . ' &middot; ' . e($s->requester?->name ?? 'Platform') . '</div>')
            ->addColumn('store', function (Subscription $s) {
                if (! $s->tenant) {
                    return '-';
                }
                $name = e($s->tenant->name);
                $link = $s->tenant->deleted_at ? $name . ' <span class="badge badge-light">Dihapus</span>' : '<a href="' . e(route('platform.tenants.show', $s->tenant_id)) . '" class="fw-semibold text-gray-900 text-hover-primary">' . $name . '</a>';

                return $link . '<div class="text-muted fs-7 pos-num">' . e($s->tenant->code) . '</div>';
            })
            ->addColumn('plan_name', fn (Subscription $s) => e($s->plan?->name ?? '-') . '<div class="text-muted fs-7">' . (int) $s->period_months . ' bulan</div>')
            ->addColumn('amount_fmt', fn (Subscription $s) => '<span class="fw-semibold">' . PosBadge::rupiah($s->amount) . '</span>')
            ->addColumn('payment', fn (Subscription $s) => e($s->payment_method ? ucfirst($s->payment_method) : '-') . ($s->payment_reference ? '<div class="text-muted fs-7 text-break">' . e($s->payment_reference) . '</div>' : ''))
            ->addColumn('status_badge', fn (Subscription $s) => PosBadge::subscription($s->status)
                . ($s->notes ? '<div class="text-muted fs-8 mt-1" title="' . e($s->notes) . '">' . e(\Illuminate\Support\Str::limit($s->notes, 60)) . '</div>' : ''))
            ->addColumn('action', function (Subscription $s) {
                if ($s->status !== SubscriptionStatus::Pending) {
                    return $s->ends_at ? '<span class="text-muted fs-7">s.d. ' . e($s->ends_at->translatedFormat('d M Y')) . '</span>' : '';
                }

                $name = e($s->tenant?->name ?? 'toko ini');

                return '<div class="d-flex justify-content-end gap-1">'
                    . '<button type="button" class="btn btn-sm btn-light-success" data-action-post="' . e(route('platform.subscriptions.approve', $s)) . '" data-table-reload="#table-subscriptions"'
                    . ' data-title="Setujui pengajuan ' . $name . '?" data-text="Paket ' . e($s->plan?->name) . ' ' . (int) $s->period_months . ' bulan akan langsung aktif." data-confirm="Setujui" data-danger="0" data-icon="question">Setujui</button>'
                    . '<button type="button" class="btn btn-sm btn-light-danger" data-action-post="' . e(route('platform.subscriptions.reject', $s)) . '" data-table-reload="#table-subscriptions" data-reason="1"'
                    . ' data-title="Tolak pengajuan ' . $name . '?" data-placeholder="Alasan penolakan (dikirim ke toko)" data-confirm="Tolak">Tolak</button>'
                    . '</div>';
            })
            ->rawColumns(['requested', 'store', 'plan_name', 'amount_fmt', 'payment', 'status_badge', 'action'])
            ->toJson();
    }

    public function approve(Request $request, Subscription $subscription): JsonResponse
    {
        if ($subscription->status !== SubscriptionStatus::Pending) {
            return response()->json(['status' => 'error', 'message' => 'Pengajuan ini sudah diproses.'], 422);
        }

        $tenant = $subscription->tenant;
        $plan = $subscription->plan;

        if ($tenant === null || $plan === null) {
            return response()->json(['status' => 'error', 'message' => 'Toko atau paket pengajuan ini sudah tidak ada.'], 422);
        }

        $subscription = $this->tenants->activate($tenant, $plan, (int) $subscription->period_months, $subscription, $request->user());

        return response()->json([
            'status' => 'success',
            'message' => "Langganan {$tenant->name} aktif sampai " . $subscription->ends_at->translatedFormat('d M Y') . '.',
        ]);
    }

    public function reject(Request $request, Subscription $subscription): JsonResponse
    {
        $request->validate(['reason' => ['required', 'string', 'min:3', 'max:300']], [], ['reason' => 'alasan penolakan']);

        if ($subscription->status !== SubscriptionStatus::Pending) {
            return response()->json(['status' => 'error', 'message' => 'Pengajuan ini sudah diproses.'], 422);
        }

        $reason = trim((string) $request->input('reason'));
        $notes = trim(($subscription->notes ? $subscription->notes . "\n" : '') . 'Ditolak: ' . $reason);

        $subscription->forceFill([
            'status' => SubscriptionStatus::Rejected,
            'notes' => $notes,
            'approved_by' => $request->user()->id,
            'approved_at' => now(),
        ])->save();

        ActivityRecorder::log('langganan', 'Menolak pengajuan langganan ' . ($subscription->tenant?->name ?? ''), ['reason' => $reason], $subscription);

        return response()->json(['status' => 'success', 'message' => 'Pengajuan ditolak.']);
    }
}
