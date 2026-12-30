<?php

namespace App\Models;

use App\Enums\Module;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Paket langganan SaaS beserta modul yang dibukanya.
 *
 * @property int $id
 * @property string $code
 * @property string $name
 * @property int $price_monthly
 * @property list<string> $modules
 * @property list<string>|null $features
 */
class Plan extends Model
{
    use HasFactory;

    protected $fillable = [
        'code', 'name', 'tagline', 'price_monthly', 'max_users', 'max_products',
        'modules', 'features', 'is_contact_only', 'is_featured', 'is_active', 'sort_order',
    ];

    protected function casts(): array
    {
        return [
            'price_monthly' => 'integer',
            'max_users' => 'integer',
            'max_products' => 'integer',
            'modules' => 'array',
            'features' => 'array',
            'is_contact_only' => 'boolean',
            'is_featured' => 'boolean',
            'is_active' => 'boolean',
        ];
    }

    /** @return HasMany<Tenant, $this> */
    public function tenants(): HasMany
    {
        return $this->hasMany(Tenant::class);
    }

    /** Apakah paket ini membuka modul tertentu. */
    public function hasModule(Module|string $module): bool
    {
        $code = $module instanceof Module ? $module->value : $module;

        return in_array($code, $this->modules ?? [], true);
    }

    /**
     * @param  Builder<Plan>  $query
     * @return Builder<Plan>
     */
    public function scopeActive(Builder $query): Builder
    {
        return $query->where('is_active', true)->orderBy('sort_order');
    }
}
