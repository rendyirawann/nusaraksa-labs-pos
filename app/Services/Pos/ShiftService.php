<?php

namespace App\Services\Pos;

use App\Enums\PaymentMethod;
use App\Enums\ShiftStatus;
use App\Models\Expense;
use App\Models\Order;
use App\Models\Shift;
use App\Models\User;
use App\Support\ActivityRecorder;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Buka & tutup shift kasir beserta rekonsiliasi kas laci.
 */
class ShiftService
{
    /** @throws ValidationException */
    public function open(User $user, int $openingCash, ?string $notes = null): Shift
    {
        if (Shift::open()->where('user_id', $user->id)->exists()) {
            throw ValidationException::withMessages(['shift' => 'Anda masih punya shift yang berjalan. Tutup dulu sebelum membuka shift baru.']);
        }

        $shift = Shift::create([
            'user_id' => $user->id,
            'status' => ShiftStatus::Open,
            'opened_at' => now(),
            'opening_cash' => $openingCash,
            'notes' => $notes,
        ]);

        ActivityRecorder::log('shift', 'Membuka shift', ['opening_cash' => $openingCash], $shift);

        return $shift;
    }

    /**
     * Tutup shift: hitung kas yang seharusnya ada lalu bandingkan dengan hitungan fisik.
     *
     * @throws ValidationException
     */
    public function close(Shift $shift, int $actualCash, ?string $notes = null): Shift
    {
        if ($shift->status !== ShiftStatus::Open) {
            throw ValidationException::withMessages(['shift' => 'Shift ini sudah ditutup.']);
        }

        return DB::transaction(function () use ($shift, $actualCash, $notes) {
            $summary = $this->summary($shift);

            $shift->forceFill([
                'status' => ShiftStatus::Closed,
                'closed_at' => now(),
                'total_sales' => $summary['total_sales'],
                'cash_sales' => $summary['cash_sales'],
                'non_cash_sales' => $summary['non_cash_sales'],
                'cash_expenses' => $summary['cash_expenses'],
                'total_orders' => $summary['total_orders'],
                'expected_cash' => $summary['expected_cash'],
                'actual_cash' => $actualCash,
                'cash_difference' => $actualCash - $summary['expected_cash'],
                'notes' => trim(($shift->notes ? $shift->notes . "\n" : '') . (string) $notes) ?: null,
            ])->save();

            ActivityRecorder::log('shift', 'Menutup shift', [
                'expected_cash' => $shift->expected_cash,
                'actual_cash' => $actualCash,
                'difference' => $shift->cash_difference,
            ], $shift);

            return $shift;
        });
    }

    /**
     * Ringkasan shift (untuk tampilan berjalan maupun saat tutup).
     *
     * @return array{total_sales:int, cash_sales:int, non_cash_sales:int, cash_expenses:int, total_orders:int, expected_cash:int, by_method: array<string,int>}
     */
    public function summary(Shift $shift): array
    {
        $byMethod = Order::query()
            ->revenue()
            ->where('shift_id', $shift->id)
            ->selectRaw('payment_method, COUNT(*) as orders, COALESCE(SUM(total), 0) as amount')
            ->groupBy('payment_method')
            ->get();

        $cash = (int) ($byMethod->firstWhere('payment_method', PaymentMethod::Cash)?->amount ?? 0);
        $total = (int) $byMethod->sum('amount');
        $expenses = (int) Expense::query()->where('shift_id', $shift->id)->where('from_cash_drawer', true)->sum('amount');

        return [
            'total_sales' => $total,
            'cash_sales' => $cash,
            'non_cash_sales' => $total - $cash,
            'cash_expenses' => $expenses,
            'total_orders' => (int) $byMethod->sum('orders'),
            'expected_cash' => $shift->opening_cash + $cash - $expenses,
            'by_method' => $byMethod->mapWithKeys(fn ($r) => [$r->payment_method?->value ?? 'lainnya' => (int) $r->amount])->all(),
        ];
    }

    /** Shift yang sedang dipegang user, bila ada. */
    public function current(User $user): ?Shift
    {
        return Shift::open()->where('user_id', $user->id)->latest('opened_at')->first();
    }
}
