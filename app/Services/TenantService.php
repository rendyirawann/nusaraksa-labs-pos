<?php

namespace App\Services;

use App\Enums\Role;
use App\Enums\SubscriptionStatus;
use App\Enums\TenantStatus;
use App\Models\Plan;
use App\Models\Subscription;
use App\Models\Tenant;
use App\Models\User;
use App\Support\ActivityRecorder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Pendaftaran tenant baru dan pengelolaan masa langganannya.
 */
class TenantService
{
    /** Lama masa coba untuk tenant baru. */
    public const TRIAL_DAYS = 14;

    /**
     * Buat tenant beserta akun pemiliknya dalam satu transaksi.
     *
     * @param  array{name:string, business_type?:string, phone?:string|null, email?:string|null, address?:string|null, city?:string|null, plan_id?:int|null}  $tenantData
     * @param  array{name:string, email:string, password:string, no_wa?:string|null}  $ownerData
     */
    public function register(array $tenantData, array $ownerData): Tenant
    {
        return DB::transaction(function () use ($tenantData, $ownerData) {
            $planId = $tenantData['plan_id'] ?? Plan::active()->where('is_contact_only', false)->value('id');

            $tenant = Tenant::create([
                ...$tenantData,
                'code' => $this->uniqueCode($tenantData['name']),
                'plan_id' => $planId,
                'status' => TenantStatus::Trial,
                'trial_ends_at' => now()->addDays(self::TRIAL_DAYS)->endOfDay(),
            ]);

            $owner = User::create([
                'tenant_id' => $tenant->id,
                'name' => $ownerData['name'],
                'username' => $this->uniqueUsername($ownerData['email']),
                'email' => $ownerData['email'],
                'no_wa' => $ownerData['no_wa'] ?? null,
                'password' => $ownerData['password'],
                'is_active' => true,
                'email_verified_at' => now(),
            ]);
            $owner->assignRole(Role::Owner->value);

            ActivityRecorder::created('tenant', "Mendaftarkan toko {$tenant->name}", $tenant->only(['code', 'name', 'plan_id']), $tenant);

            return $tenant;
        });
    }

    /**
     * Aktifkan langganan: perpanjang dari akhir masa aktif (atau hari ini bila sudah lewat).
     */
    public function activate(Tenant $tenant, Plan $plan, int $months, ?Subscription $subscription = null, ?User $approver = null): Subscription
    {
        return DB::transaction(function () use ($tenant, $plan, $months, $subscription, $approver) {
            $currentEnd = $tenant->status === TenantStatus::Active ? $tenant->subscription_ends_at : null;
            $start = $currentEnd !== null && $currentEnd->isFuture() ? $currentEnd->copy() : now();
            $end = $start->copy()->addMonthsNoOverflow($months)->endOfDay();

            $subscription ??= new Subscription(['tenant_id' => $tenant->id]);
            $subscription->fill([
                'plan_id' => $plan->id,
                'period_months' => $months,
                'amount' => $subscription->amount ?: $plan->price_monthly * $months,
                'status' => SubscriptionStatus::Active,
                'starts_at' => $start,
                'ends_at' => $end,
                'approved_by' => $approver?->id,
                'approved_at' => now(),
            ])->save();

            $tenant->forceFill([
                'plan_id' => $plan->id,
                'status' => TenantStatus::Active,
                'subscription_ends_at' => $end,
            ])->save();

            ActivityRecorder::log('langganan', "Mengaktifkan paket {$plan->name} untuk {$tenant->name} ({$months} bulan)", ['ends_at' => $end->toDateString()], $tenant);

            return $subscription;
        });
    }

    /** Tandai tenant yang masa aktifnya sudah habis. Dipanggil scheduler harian. */
    public function expireOverdue(): int
    {
        $trial = Tenant::query()->where('status', TenantStatus::Trial)->where('trial_ends_at', '<', now())->update(['status' => TenantStatus::Expired]);
        $active = Tenant::query()->where('status', TenantStatus::Active)->where('subscription_ends_at', '<', now())->update(['status' => TenantStatus::Expired]);

        return $trial + $active;
    }

    private function uniqueCode(string $name): string
    {
        $base = Str::upper(Str::substr(preg_replace('/[^A-Za-z0-9]/', '', Str::ascii($name)) ?: 'TOKO', 0, 6));

        do {
            $code = $base . random_int(100, 999);
        } while (Tenant::withTrashed()->where('code', $code)->exists());

        return $code;
    }

    private function uniqueUsername(string $email): string
    {
        $base = Str::slug(Str::before($email, '@'), '_') ?: 'user';
        $username = $base;
        $i = 1;

        while (User::where('username', $username)->exists()) {
            $username = $base . '_' . $i++;
        }

        return $username;
    }
}
