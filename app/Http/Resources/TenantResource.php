<?php

namespace App\Http\Resources;

use App\Models\Tenant;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin Tenant */
class TenantResource extends JsonResource
{
    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'code' => $this->code,
            'name' => $this->name,
            'business_type' => $this->business_type?->value,
            'phone' => $this->phone,
            'address' => $this->address,
            'city' => $this->city,
            'logo_url' => $this->logo_url,
            'tax_percent' => (float) $this->tax_percent,
            'service_percent' => (float) $this->service_percent,
            'use_tables' => (bool) $this->use_tables,
            'receipt_header' => $this->receipt_header,
            'receipt_footer' => $this->receipt_footer,
            'status' => $this->status?->value,
            'access_ends_at' => $this->accessEndsAt()?->toIso8601String(),
            'has_access' => $this->hasAccess(),
            'days_left' => $this->daysLeft(),
            'plan' => $this->whenLoaded('plan', fn () => $this->plan ? [
                'code' => $this->plan->code,
                'name' => $this->plan->name,
                'modules' => $this->plan->modules ?? [],
            ] : null),
        ];
    }
}
