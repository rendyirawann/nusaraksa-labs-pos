<?php

namespace App\Http\Requests\Pos;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Carbon;

/** Rentang tanggal laporan (maksimal 366 hari, bawaan 7 hari terakhir). */
class DateRangeRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'date_from' => ['nullable', 'date_format:Y-m-d'],
            'date_to' => ['nullable', 'date_format:Y-m-d', 'after_or_equal:date_from'],
        ];
    }

    /** @return array<string, string> */
    public function attributes(): array
    {
        return ['date_from' => 'tanggal awal', 'date_to' => 'tanggal akhir'];
    }

    /** @return array{0:string, 1:string} [awal hari, akhir hari] */
    public function range(int $defaultDays = 7): array
    {
        $to = $this->filled('date_to') ? Carbon::parse($this->input('date_to')) : today();
        $from = $this->filled('date_from') ? Carbon::parse($this->input('date_from')) : $to->copy()->subDays($defaultDays - 1);

        if ($from->diffInDays($to) > 366) {
            $from = $to->copy()->subDays(366);
        }

        return [$from->startOfDay()->toDateTimeString(), $to->endOfDay()->toDateTimeString()];
    }
}
