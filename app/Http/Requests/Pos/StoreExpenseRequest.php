<?php

namespace App\Http\Requests\Pos;

use App\Enums\ExpenseCategory;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/** Mencatat pengeluaran toko. */
class StoreExpenseRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('expense.manage') ?? false;
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'category' => ['required', Rule::enum(ExpenseCategory::class)],
            'description' => ['required', 'string', 'max:200'],
            'amount' => ['required', 'integer', 'min:1', 'max:1000000000'],
            'from_cash_drawer' => ['sometimes', 'boolean'],
            'spent_at' => ['nullable', 'date', 'before_or_equal:now'],
        ];
    }

    /** @return array<string, string> */
    public function attributes(): array
    {
        return [
            'category' => 'kategori',
            'description' => 'keterangan',
            'amount' => 'nominal',
            'from_cash_drawer' => 'diambil dari laci kas',
            'spent_at' => 'tanggal',
        ];
    }
}
