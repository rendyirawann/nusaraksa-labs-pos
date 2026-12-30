<?php

namespace App\Models;

use App\Enums\BusinessType;
use App\Enums\Module;
use App\Enums\TenantStatus;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Facades\Storage;

/**
 * Tenant = satu usaha/toko pelanggan SaaS. Semua data operasional
 * (produk, pesanan, shift, stok) terikat ke tenant.
 *
 * @property int $id
 * @property string $code
 * @property string $name
 * @property TenantStatus $status
 * @property BusinessType $business_type
 * @property \Illuminate\Support\Carbon|null $trial_ends_at
 * @property \Illuminate\Support\Carbon|null $subscription_ends_at
 * @property float $tax_percent
 * @property float $service_percent
 * @property bool $use_tables
 * @property Plan|null $plan
 */
class Tenant extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'code', 'name', 'business_type', 'phone', 'email', 'address', 'city', 'logo',
        'plan_id', 'status', 'trial_ends_at', 'subscription_ends_at', 'tax_percent',
        'service_percent', 'receipt_header', 'receipt_footer', 'use_tables',
    ];

    protected function casts(): array
    {
        return [
            'status' => TenantStatus::class,
            'business_type' => BusinessType::class,
            'trial_ends_at' => 'datetime',
            'subscription_ends_at' => 'datetime',
            'tax_percent' => 'float',
            'service_percent' => 'float',
            'use_tables' => 'boolean',
        ];
    }

    /** @return BelongsTo<Plan, $this> */
    public function plan(): BelongsTo
    {
        return $this->belongsTo(Plan::class);
    }

    /** @return HasMany<User, $this> */
    public function users(): HasMany
    {
        return $this->hasMany(User::class);
    }

    /** @return HasMany<Subscription, $this> */
    public function subscriptions(): HasMany
    {
        return $this->hasMany(Subscription::class)->latest();
    }

    /** Tanggal akhir akses: akhir langganan aktif, atau akhir masa coba. */
    public function accessEndsAt(): ?\Illuminate\Support\Carbon
    {
        return $this->status === TenantStatus::Trial ? $this->trial_ends_at : $this->subscription_ends_at;
    }

    /** Toko boleh bertransaksi: aktif/trial dan belum lewat masa berlakunya. */
    public function hasAccess(): bool
    {
        if (! in_array($this->status, [TenantStatus::Trial, TenantStatus::Active], true)) {
            return false;
        }

        $ends = $this->accessEndsAt();

        return $ends === null || $ends->isFuture();
    }

    /** Sisa hari akses, atau null bila tanpa batas. */
    public function daysLeft(): ?int
    {
        $ends = $this->accessEndsAt();

        return $ends === null ? null : max(0, (int) ceil(now()->diffInDays($ends, false)));
    }

    /** Modul tersedia lewat paket tenant. */
    public function hasModule(Module|string $module): bool
    {
        return $this->plan?->hasModule($module) ?? false;
    }

    public function getLogoUrlAttribute(): ?string
    {
        return $this->logo ? Storage::disk('public')->url($this->logo) : null;
    }
}
