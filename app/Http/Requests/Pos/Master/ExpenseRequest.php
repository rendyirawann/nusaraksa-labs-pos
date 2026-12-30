<?php

namespace App\Http\Requests\Pos\Master;

use App\Enums\ExpenseCategory;
use App\Enums\Role;
use App\Models\Expense;
use App\Models\User;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/** Simpan / ubah pengeluaran operasional. */
class ExpenseRequest extends FormRequest
{
    public function authorize(): bool
    {
        $user = $this->user();
        $expense = $this->route('expense');

        if (! $user?->can('expense.manage')) {
            return false;
        }

        return ! $expense instanceof Expense || self::canModify($user, $expense);
    }

    /**
     * Pemilik/admin boleh mengubah semua pengeluaran. Peran lain (kasir)
     * hanya pengeluaran miliknya yang dicatat hari ini.
     */
    public static function canModify(User $user, Expense $expense): bool
    {
        if (! $user->can('expense.manage')) {
            return false;
        }

        if ($user->isSuperadmin() || $user->hasAnyRole([Role::Owner->value, Role::Admin->value])) {
            return true;
        }

        return $expense->user_id === $user->id && $expense->created_at?->isToday();
    }

    protected function prepareForValidation(): void
    {
        $amount = preg_replace('/\D/', '', (string) $this->input('amount'));

        $this->merge([
            'amount' => $amount === '' ? null : $amount,
            'description' => trim((string) $this->input('description')),
        ]);
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        $fromDrawer = $this->boolean('from_cash_drawer');

        return [
            'category' => ['required', Rule::in(ExpenseCategory::values())],
            'description' => ['required', 'string', 'max:255'],
            'amount' => ['required', 'integer', 'min:1', 'max:1000000000'],
            // Uang dari laci kas selalu tercatat hari ini (masuk rekap shift berjalan).
            'spent_at' => array_merge(['required', 'date', 'before_or_equal:today'], $fromDrawer ? ['after_or_equal:today'] : []),
            'from_cash_drawer' => ['sometimes', 'boolean'],
        ];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return [
            'spent_at.before_or_equal' => 'Tanggal pengeluaran tidak boleh di masa depan.',
            'spent_at.after_or_equal' => 'Pengeluaran dari laci kas harus bertanggal hari ini.',
        ];
    }

    /** @return array<string, string> */
    public function attributes(): array
    {
        return [
            'category' => 'kategori',
            'description' => 'keterangan',
            'amount' => 'jumlah',
            'spent_at' => 'tanggal',
            'from_cash_drawer' => 'sumber dana',
        ];
    }
}
