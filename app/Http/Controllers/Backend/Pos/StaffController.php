<?php

namespace App\Http\Controllers\Backend\Pos;

use App\Enums\Role;
use App\Http\Controllers\Controller;
use App\Http\Requests\Pos\Store\StaffRequest;
use App\Models\Order;
use App\Models\Shift;
use App\Models\User;
use App\Support\ActivityRecorder;
use App\Support\PosBadge;
use App\Support\Tenancy\TenantContext;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Yajra\DataTables\Facades\DataTables;

/**
 * Akun staf toko (admin, kasir, dapur). Dibatasi ke toko aktif dan
 * kuota akun aktif sesuai paket.
 */
class StaffController extends Controller
{
    public function __construct(private readonly TenantContext $context) {}

    public function index(): View
    {
        $tenant = $this->context->require()->load('plan');

        return view('backend.pos.staff.index', [
            'roles' => Role::staffOptions(),
            'maxUsers' => (int) ($tenant->plan?->max_users ?? 0),
            'activeCount' => $this->activeCount(),
            'counts' => $this->roleCounts(),
        ]);
    }

    public function data(Request $request): JsonResponse
    {
        $me = $request->user();

        return DataTables::eloquent($this->staffQuery()->with('roles:id,name')->select('users.*'))
            ->filter(function (Builder $q) use ($request) {
                $keyword = mb_strtolower(trim((string) $request->input('search.value')));
                if ($keyword !== '') {
                    $like = '%' . $keyword . '%';
                    $q->where(fn (Builder $w) => $w->whereRaw('LOWER(users.name) LIKE ?', [$like])
                        ->orWhereRaw('LOWER(users.email) LIKE ?', [$like])
                        ->orWhereRaw('LOWER(users.username) LIKE ?', [$like]));
                }

                if ($role = $request->input('role')) {
                    $q->whereHas('roles', fn (Builder $r) => $r->where('name', (string) $role));
                }
            })
            ->addColumn('person', function (User $u) use ($me) {
                $accent = ['owner' => 'amber', 'admin' => 'violet', 'kasir' => 'teal', 'kitchen' => 'rose'][$u->roles->first()?->name] ?? 'slate';

                return '<div class="d-flex align-items-center gap-3">'
                    . '<span class="pm-avatar pm-accent-' . $accent . '">' . e($u->initials) . '</span>'
                    . '<div class="min-w-0"><div class="fw-semibold text-gray-900">' . e($u->name)
                    . ($u->id === $me->id ? ' <span class="badge badge-light-primary ms-1">Anda</span>' : '') . '</div>'
                    . '<div class="text-muted fs-7 text-truncate">' . e($u->email) . '</div></div></div>';
            })
            ->addColumn('role_label', function (User $u) {
                $role = Role::tryFrom((string) $u->roles->first()?->name);

                return PosBadge::make($role?->label() ?? '-', match ($role) {
                    Role::Owner => 'warning',
                    Role::Admin => 'info',
                    Role::Cashier => 'primary',
                    Role::Kitchen => 'danger',
                    default => 'secondary',
                });
            })
            ->editColumn('no_wa', fn (User $u) => e($u->no_wa ?: '-'))
            ->addColumn('status', fn (User $u) => view('backend.pos.partials.status-badge', ['active' => $u->is_active])->render())
            ->addColumn('last_login_fmt', fn (User $u) => $u->last_login ? '<span title="' . e($u->last_login->translatedFormat('d M Y H.i')) . '">' . e($u->last_login->diffForHumans()) . '</span>' : '<span class="text-muted">Belum pernah</span>')
            ->addColumn('action', function (User $u) use ($me) {
                $isOwner = $u->isOwner();

                return view('backend.pos.partials.row-actions', [
                    'canManage' => true,
                    'editUrl' => route('pos.staff.update', $u),
                    'deleteUrl' => $isOwner || $u->id === $me->id ? null : route('pos.staff.destroy', $u),
                    'name' => $u->name,
                    'row' => [
                        'name' => $u->name,
                        'email' => $u->email,
                        'username' => $u->username,
                        'no_wa' => $u->no_wa,
                        'role' => $isOwner ? '' : $u->roles->first()?->name,
                        'is_active' => $u->is_active,
                        'is_owner' => $isOwner,
                        'is_self' => $u->id === $me->id,
                    ],
                ])->render();
            })
            ->rawColumns(['person', 'role_label', 'status', 'last_login_fmt', 'action'])
            ->toJson();
    }

    public function store(StaffRequest $request): JsonResponse
    {
        $data = $request->validated();
        $active = $request->boolean('is_active', true);

        if ($active) {
            $this->ensureQuota();
        }

        $user = DB::transaction(function () use ($data, $active) {
            $user = new User([
                'tenant_id' => $this->context->id(),
                'name' => $data['name'],
                'email' => $data['email'],
                'username' => $data['username'],
                'no_wa' => $data['no_wa'] ?? null,
                'password' => $data['password'],
                'is_active' => $active,
            ]);
            $user->forceFill(['email_verified_at' => now()])->save();
            $user->syncRoles([$data['role']]);

            return $user;
        });

        ActivityRecorder::created('staf', "Menambah staf {$user->name}", $user->only(['name', 'email', 'username']) + ['role' => $data['role']], $user);

        return response()->json(['status' => 'success', 'message' => 'Staf ditambahkan. Bagikan email dan kata sandinya ke yang bersangkutan.']);
    }

    public function update(StaffRequest $request, User $staff): JsonResponse
    {
        $data = $request->validated();
        $isOwner = $staff->isOwner();
        $isSelf = $staff->id === $request->user()->id;

        $active = ($isOwner || $isSelf) ? true : $request->boolean('is_active');

        if ($active && ! $staff->is_active) {
            $this->ensureQuota();
        }

        $before = $staff->only(['name', 'email', 'username', 'no_wa', 'is_active']) + ['role' => $staff->roles->first()?->name];

        DB::transaction(function () use ($staff, $data, $active, $isOwner) {
            $staff->fill([
                'name' => $data['name'],
                'email' => $data['email'],
                'username' => $data['username'],
                'no_wa' => $data['no_wa'] ?? null,
                'is_active' => $active,
            ]);

            if (! empty($data['password'])) {
                $staff->password = $data['password'];
            }

            $staff->save();

            if (! $isOwner && ! empty($data['role'])) {
                $staff->syncRoles([$data['role']]);
            }
        });

        if (! $active) {
            $staff->tokens()->delete();
        }

        $after = $staff->fresh()->only(['name', 'email', 'username', 'no_wa', 'is_active']) + ['role' => $staff->roles()->first()?->name];
        if (! empty($data['password'])) {
            $after['password'] = 'diubah';
        }

        ActivityRecorder::updated('staf', "Mengubah staf {$staff->name}", $before, $after, $staff);

        return response()->json(['status' => 'success', 'message' => 'Data staf diperbarui.']);
    }

    public function destroy(Request $request, User $staff): JsonResponse
    {
        abort_unless($staff->tenant_id !== null && (int) $staff->tenant_id === $this->context->id() && ! $staff->isSuperadmin(), 404);

        if ($staff->isOwner()) {
            return response()->json(['status' => 'error', 'message' => 'Akun pemilik toko tidak bisa dihapus.'], 422);
        }

        if ($staff->id === $request->user()->id) {
            return response()->json(['status' => 'error', 'message' => 'Anda tidak bisa menghapus akun sendiri.'], 422);
        }

        $hasHistory = Order::query()->where('user_id', $staff->id)->exists()
            || Shift::query()->where('user_id', $staff->id)->exists();

        if ($hasHistory) {
            $staff->forceFill(['is_active' => false])->save();
            $staff->tokens()->delete();
            ActivityRecorder::updated('staf', "Menonaktifkan staf {$staff->name}", ['is_active' => true], ['is_active' => false], $staff);

            return response()->json([
                'status' => 'success',
                'message' => "{$staff->name} sudah punya riwayat transaksi, jadi akunnya dinonaktifkan (tidak dihapus).",
            ]);
        }

        $snapshot = $staff->only(['name', 'email', 'username']);
        $staff->tokens()->delete();
        $staff->syncRoles([]);
        $staff->delete();
        ActivityRecorder::deleted('staf', "Menghapus staf {$snapshot['name']}", $snapshot);

        return response()->json(['status' => 'success', 'message' => 'Akun staf dihapus.']);
    }

    /** User milik toko aktif, tanpa Superadmin. */
    private function staffQuery(): Builder
    {
        return User::query()
            ->where('users.tenant_id', $this->context->id())
            ->whereDoesntHave('roles', fn (Builder $r) => $r->where('name', Role::Superadmin->value));
    }

    private function activeCount(): int
    {
        return $this->staffQuery()->where('users.is_active', true)->count();
    }

    /** @return array<string, int> */
    private function roleCounts(): array
    {
        $counts = [];
        foreach ([Role::Owner, Role::Admin, Role::Cashier, Role::Kitchen] as $role) {
            $counts[$role->value] = $this->staffQuery()->whereHas('roles', fn (Builder $r) => $r->where('name', $role->value))->count();
        }

        return $counts;
    }

    /**
     * Tolak bila jumlah akun aktif sudah mencapai batas paket (0 = tanpa batas).
     *
     * @throws ValidationException
     */
    private function ensureQuota(): void
    {
        $max = (int) ($this->context->require()->plan?->max_users ?? 0);

        if ($max > 0 && $this->activeCount() >= $max) {
            throw ValidationException::withMessages([
                'quota' => "Paket toko ini dibatasi {$max} akun aktif. Nonaktifkan akun lain atau upgrade paket di menu Langganan.",
            ]);
        }
    }
}
