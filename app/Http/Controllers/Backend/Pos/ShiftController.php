<?php

namespace App\Http\Controllers\Backend\Pos;

use App\Enums\Role;
use App\Enums\ShiftStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\Pos\CloseShiftRequest;
use App\Http\Requests\Pos\OpenShiftRequest;
use App\Http\Resources\ShiftResource;
use App\Models\Shift;
use App\Models\User;
use App\Services\Pos\ShiftService;
use App\Support\PosBadge;
use App\Support\Tenancy\TenantContext;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Yajra\DataTables\Facades\DataTables;

/**
 * Shift kasir: buka/tutup shift sendiri, riwayat shift, dan rekap per shift.
 * Pemilik/admin melihat shift semua kasir; kasir hanya shift miliknya.
 */
class ShiftController extends Controller
{
    public function __construct(
        private readonly ShiftService $shifts,
        private readonly TenantContext $context,
    ) {}

    public function index(Request $request): View
    {
        $user = $request->user();
        $current = $this->shifts->current($user);

        return view('backend.pos.shifts.index', [
            'current' => $current,
            'summary' => $current ? $this->shifts->summary($current) : null,
            'seeAll' => $this->seesAll($user),
            'cashiers' => $this->seesAll($user)
                ? User::query()->where('tenant_id', $this->context->id())->orderBy('name')->pluck('name', 'id')
                : collect(),
            'lastClosed' => Shift::query()->where('user_id', $user->id)->where('status', ShiftStatus::Closed)->latest('closed_at')->first(),
        ]);
    }

    public function data(Request $request): JsonResponse
    {
        $user = $request->user();
        $query = Shift::query()->with('user:id,name')->select('shifts.*');

        if (! $this->seesAll($user)) {
            $query->where('shifts.user_id', $user->id);
        } elseif ($request->filled('cashier')) {
            $query->where('shifts.user_id', (string) $request->input('cashier'));
        }

        if ($status = ShiftStatus::tryFrom((string) $request->input('status'))) {
            $query->where('shifts.status', $status);
        }

        if ($request->filled('date_from') && strtotime((string) $request->input('date_from'))) {
            $query->where('shifts.opened_at', '>=', Carbon::parse($request->input('date_from'))->startOfDay());
        }

        if ($request->filled('date_to') && strtotime((string) $request->input('date_to'))) {
            $query->where('shifts.opened_at', '<=', Carbon::parse($request->input('date_to'))->endOfDay());
        }

        $live = [];
        $summaryOf = function (Shift $s) use (&$live): array {
            if ($s->status !== ShiftStatus::Open) {
                return [
                    'total_sales' => $s->total_sales,
                    'total_orders' => $s->total_orders,
                    'expected_cash' => $s->expected_cash,
                ];
            }

            return $live[$s->id] ??= $this->shifts->summary($s);
        };

        return DataTables::eloquent($query)
            ->filter(function (Builder $q) use ($request) {
                $keyword = mb_strtolower(trim((string) $request->input('search.value')));
                if ($keyword !== '') {
                    $q->whereHas('user', fn (Builder $u) => $u->whereRaw('LOWER(name) LIKE ?', ['%' . $keyword . '%']));
                }
            })
            ->addColumn('opened', fn (Shift $s) => '<a href="' . e(route('pos.shifts.show', $s)) . '" class="fw-semibold text-gray-900 text-hover-primary">' . e($s->opened_at->translatedFormat('d M Y')) . '</a><div class="text-muted fs-7">' . e($s->opened_at->format('H.i')) . ' – ' . e($s->closed_at?->format('H.i') ?? 'sekarang') . '</div>')
            ->addColumn('cashier', fn (Shift $s) => e($s->user?->name ?? '-'))
            ->addColumn('status_badge', fn (Shift $s) => PosBadge::shift($s->status))
            ->addColumn('opening', fn (Shift $s) => PosBadge::rupiah($s->opening_cash))
            ->addColumn('sales', fn (Shift $s) => '<span class="fw-semibold">' . PosBadge::rupiah($summaryOf($s)['total_sales']) . '</span>')
            ->addColumn('orders', fn (Shift $s) => (int) $summaryOf($s)['total_orders'])
            ->addColumn('expected', fn (Shift $s) => PosBadge::rupiah($summaryOf($s)['expected_cash']))
            ->addColumn('actual', fn (Shift $s) => $s->actual_cash !== null ? PosBadge::rupiah($s->actual_cash) : '<span class="text-muted">–</span>')
            ->addColumn('difference', function (Shift $s) {
                if ($s->cash_difference === null) {
                    return '<span class="text-muted">–</span>';
                }
                $class = $s->cash_difference === 0 ? 'text-success' : ($s->cash_difference > 0 ? 'text-primary' : 'text-danger');

                return '<span class="fw-semibold ' . $class . '">' . ($s->cash_difference > 0 ? '+' : '') . PosBadge::rupiah($s->cash_difference) . '</span>';
            })
            ->addColumn('action', fn (Shift $s) => '<a href="' . e(route('pos.shifts.show', $s)) . '" class="btn btn-icon btn-sm btn-light btn-active-light-primary" title="Lihat rekap" aria-label="Lihat rekap shift"><i class="ki-outline ki-eye fs-5"></i></a>')
            ->rawColumns(['opened', 'status_badge', 'sales', 'actual', 'difference', 'action'])
            ->toJson();
    }

    public function show(Request $request, Shift $shift): View
    {
        $this->authorizeShift($request->user(), $shift);

        $shift->load('user:id,name');
        $orders = $shift->orders()->with('diningTable:id,code')->withCount('items')->latest('id')->get();
        $expenses = $shift->expenses()->with('user:id,name')->latest('id')->get();

        return view('backend.pos.shifts.show', [
            'shift' => $shift,
            'summary' => $this->shifts->summary($shift),
            'orders' => $orders,
            'expenses' => $expenses,
            'tenant' => $this->context->tenant(),
            'canClose' => $shift->status === ShiftStatus::Open && $this->canClose($request->user(), $shift),
        ]);
    }

    public function open(OpenShiftRequest $request): JsonResponse|RedirectResponse
    {
        $shift = $this->shifts->open($request->user(), (int) $request->validated('opening_cash'), $request->validated('notes'));
        $message = 'Shift dibuka. Selamat bekerja.';

        if ($request->expectsJson()) {
            return response()->json([
                'status' => 'success',
                'message' => $message,
                'data' => (new ShiftResource($shift))->resolve(),
            ]);
        }

        return redirect()->back()->with('success', $message);
    }

    public function close(CloseShiftRequest $request, Shift $shift): JsonResponse|RedirectResponse
    {
        abort_unless($this->canClose($request->user(), $shift), 403, 'Anda hanya bisa menutup shift milik sendiri.');

        $shift = $this->shifts->close($shift, (int) $request->validated('actual_cash'), $request->validated('notes'));

        $diff = (int) $shift->cash_difference;
        $message = $diff === 0
            ? 'Shift ditutup. Kas sesuai.'
            : 'Shift ditutup. Selisih kas ' . ($diff > 0 ? '+' : '') . PosBadge::rupiah($diff) . '.';

        if ($request->expectsJson()) {
            return response()->json([
                'status' => 'success',
                'message' => $message,
                'data' => (new ShiftResource($shift))->resolve(),
                'redirect' => route('pos.shifts.show', $shift),
            ]);
        }

        return redirect()->back()->with('success', $message);
    }

    /** Pemilik, admin, dan Superadmin melihat semua shift toko. */
    private function seesAll(User $user): bool
    {
        return $user->hasAnyRole([Role::Owner->value, Role::Admin->value, Role::Superadmin->value]);
    }

    private function canClose(User $user, Shift $shift): bool
    {
        return $shift->user_id === $user->id || $this->seesAll($user);
    }

    private function authorizeShift(User $user, Shift $shift): void
    {
        abort_unless($shift->user_id === $user->id || $this->seesAll($user), 403, 'Anda hanya bisa melihat shift milik sendiri.');
    }
}
