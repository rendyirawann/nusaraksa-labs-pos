<?php

namespace App\Http\Controllers\Backend\Pos;

use App\Enums\ExpenseCategory;
use App\Enums\ShiftStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\Pos\Master\ExpenseRequest;
use App\Models\Expense;
use App\Models\User;
use App\Services\Pos\ShiftService;
use App\Support\ActivityRecorder;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Validation\ValidationException;
use Yajra\DataTables\Facades\DataTables;

/**
 * Pengeluaran operasional. Bila diambil dari laci kas, ditautkan ke shift
 * kasir yang sedang berjalan agar masuk ke rekonsiliasi kas.
 */
class ExpenseController extends Controller
{
    private const LOCKED_MESSAGE = 'Pengeluaran ini sudah masuk rekap shift yang ditutup, jadi tidak bisa diubah atau dihapus.';

    public function __construct(private readonly ShiftService $shifts) {}

    public function index(Request $request): View
    {
        $user = $request->user();
        $month = Expense::query()->where('spent_at', '>=', now()->startOfMonth()->toDateString());
        $topCategory = (clone $month)->selectRaw('category, SUM(amount) as total')->groupBy('category')->orderByDesc('total')->first();

        return view('backend.pos.expenses.index', [
            'categories' => ExpenseCategory::options(),
            'shift' => $this->shifts->current($user),
            'stats' => [
                'today' => (int) Expense::query()->whereDate('spent_at', today())->sum('amount'),
                'month' => (int) (clone $month)->sum('amount'),
                'drawer' => (int) Expense::query()->whereDate('spent_at', today())->where('from_cash_drawer', true)->sum('amount'),
                'top' => $topCategory?->category?->label(),
            ],
        ]);
    }

    public function data(Request $request): JsonResponse
    {
        $user = $request->user();
        $query = Expense::query()->with(['user:id,name', 'shift:id,status'])->select('expenses.*');
        $this->applyFilters($query, $request);
        $total = (int) (clone $query)->sum('amount');

        return DataTables::eloquent($query)
            ->filterColumn('description', fn ($q, string $keyword) => $q->whereRaw('LOWER(expenses.description) LIKE ?', ['%' . mb_strtolower($keyword) . '%']))
            ->addColumn('category_label', fn (Expense $e) => $e->category->label())
            ->addColumn('user_name', fn (Expense $e) => $e->user?->name)
            ->addColumn('date', fn (Expense $e) => $e->spent_at?->translatedFormat('d M Y'))
            ->addColumn('action', function (Expense $e) use ($user) {
                $locked = $this->isLocked($e);

                return view('backend.pos.partials.row-actions', [
                    'canManage' => ! $locked && ExpenseRequest::canModify($user, $e),
                    'editUrl' => route('pos.expenses.update', $e),
                    'deleteUrl' => route('pos.expenses.destroy', $e),
                    'name' => 'pengeluaran ini',
                    'row' => [
                        'category' => $e->category->value,
                        'description' => $e->description,
                        'amount' => $e->amount,
                        'spent_at' => $e->spent_at?->toDateString(),
                        'from_cash_drawer' => $e->from_cash_drawer,
                    ],
                ])->render();
            })
            ->with('total', $total)
            ->rawColumns(['action'])
            ->toJson();
    }

    public function store(ExpenseRequest $request): JsonResponse
    {
        $fromDrawer = $request->boolean('from_cash_drawer');
        $shiftId = $fromDrawer ? $this->openShiftId($request->user()) : null;

        $expense = Expense::create([
            'category' => $request->validated('category'),
            'description' => $request->validated('description'),
            'amount' => (int) $request->validated('amount'),
            'spent_at' => $request->validated('spent_at'),
            'from_cash_drawer' => $fromDrawer,
            'shift_id' => $shiftId,
            'user_id' => $request->user()->id,
        ]);

        ActivityRecorder::created('pengeluaran', "Mencatat pengeluaran {$expense->description}", $expense->only(['category', 'description', 'amount', 'from_cash_drawer']), $expense);

        return response()->json(['status' => 'success', 'message' => 'Pengeluaran dicatat.']);
    }

    public function update(ExpenseRequest $request, Expense $expense): JsonResponse
    {
        $this->ensureNotLocked($expense);

        $old = $expense->only(['category', 'description', 'amount', 'spent_at', 'from_cash_drawer', 'shift_id']);
        $fromDrawer = $request->boolean('from_cash_drawer');

        // Tetap di shift asal bila sudah dari laci kas; selain itu pakai shift user yang berjalan.
        $shiftId = match (true) {
            ! $fromDrawer => null,
            $expense->from_cash_drawer && $expense->shift_id !== null => $expense->shift_id,
            default => $this->openShiftId($request->user()),
        };

        $expense->update([
            'category' => $request->validated('category'),
            'description' => $request->validated('description'),
            'amount' => (int) $request->validated('amount'),
            'spent_at' => $request->validated('spent_at'),
            'from_cash_drawer' => $fromDrawer,
            'shift_id' => $shiftId,
        ]);

        ActivityRecorder::updated('pengeluaran', "Mengubah pengeluaran {$expense->description}", $old, $expense->only(array_keys($old)), $expense);

        return response()->json(['status' => 'success', 'message' => 'Pengeluaran diperbarui.']);
    }

    public function destroy(Request $request, Expense $expense): JsonResponse
    {
        abort_unless(ExpenseRequest::canModify($request->user(), $expense), 403, 'Anda hanya bisa menghapus pengeluaran milik sendiri yang dicatat hari ini.');

        if ($this->isLocked($expense)) {
            return response()->json(['status' => 'error', 'message' => self::LOCKED_MESSAGE], 422);
        }

        $expense->delete();
        ActivityRecorder::deleted('pengeluaran', "Menghapus pengeluaran {$expense->description}", $expense->only(['category', 'description', 'amount', 'spent_at']), $expense);

        return response()->json(['status' => 'success', 'message' => 'Pengeluaran dihapus.']);
    }

    /** @param  Builder<Expense>  $query */
    private function applyFilters(Builder $query, Request $request): void
    {
        if ($from = $this->date($request->input('date_from'))) {
            $query->where('expenses.spent_at', '>=', $from->toDateString());
        }
        if ($to = $this->date($request->input('date_to'))) {
            // Pakai "< besok" agar tetap benar bila kolom tanggal tersimpan dengan jam.
            $query->where('expenses.spent_at', '<', $to->copy()->addDay()->toDateString());
        }
        if (ExpenseCategory::tryFrom((string) $request->input('category'))) {
            $query->where('expenses.category', $request->input('category'));
        }
    }

    /** @throws ValidationException */
    private function openShiftId(User $user): int
    {
        $shift = $this->shifts->current($user);

        if ($shift === null) {
            throw ValidationException::withMessages([
                'from_cash_drawer' => 'Anda belum membuka shift, jadi tidak ada laci kas yang bisa dipakai. Buka shift dulu atau matikan opsi ini.',
            ]);
        }

        return $shift->id;
    }

    /** Pengeluaran yang sudah masuk rekap shift tertutup tidak boleh diubah. */
    private function isLocked(Expense $expense): bool
    {
        return $expense->shift !== null && $expense->shift->status !== ShiftStatus::Open;
    }

    /** @throws ValidationException */
    private function ensureNotLocked(Expense $expense): void
    {
        if ($this->isLocked($expense)) {
            throw ValidationException::withMessages(['amount' => self::LOCKED_MESSAGE]);
        }
    }

    private function date(mixed $value): ?Carbon
    {
        if (! is_string($value) || ! preg_match('/^\d{4}-\d{2}-\d{2}$/', $value)) {
            return null;
        }

        try {
            return Carbon::createFromFormat('Y-m-d', $value);
        } catch (\Throwable) {
            return null;
        }
    }
}
