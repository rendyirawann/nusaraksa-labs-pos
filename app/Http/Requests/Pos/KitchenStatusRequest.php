<?php

namespace App\Http\Requests\Pos;

use App\Enums\KitchenStatus;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/** Ubah status masak satu item atau satu pesanan. */
class KitchenStatusRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('view_kitchen') ?? false;
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return ['status' => ['required', Rule::enum(KitchenStatus::class)]];
    }

    /** @return array<string, string> */
    public function attributes(): array
    {
        return ['status' => 'status dapur'];
    }

    public function kitchenStatus(): KitchenStatus
    {
        return KitchenStatus::from($this->validated('status'));
    }
}
