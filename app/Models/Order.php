<?php

namespace App\Models;

use App\Enums\OrderStatus;
use App\Enums\OrderType;
use App\Enums\PaymentMethod;
use App\Enums\PaymentStatus;
use App\Models\Concerns\BelongsToTenant;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Pesanan beserta ringkasan pembayarannya. Semua nominal dalam rupiah.
 *
 * @property int $id
 * @property int $tenant_id
 * @property string $invoice_no
 * @property int $queue_number
 * @property OrderType $order_type
 * @property OrderStatus $status
 * @property PaymentStatus $payment_status
 * @property PaymentMethod|null $payment_method
 * @property int $subtotal
 * @property int $discount
 * @property int $tax
 * @property int $service_charge
 * @property int $total
 * @property int $paid_amount
 * @property int $change_amount
 * @property \Illuminate\Support\Carbon $created_at
 * @property \Illuminate\Support\Carbon|null $paid_at
 */
class Order extends Model
{
    use BelongsToTenant, HasFactory;

    protected $fillable = [
        'tenant_id', 'shift_id', 'user_id', 'customer_id', 'dining_table_id', 'promo_id', 'invoice_no',
        'queue_number', 'customer_name', 'order_type', 'status', 'payment_status', 'payment_method',
        'subtotal', 'discount', 'tax', 'service_charge', 'total', 'paid_amount', 'change_amount',
        'notes', 'source', 'client_txn_id', 'paid_at', 'completed_at', 'cancelled_at', 'cancel_reason',
    ];

    protected function casts(): array
    {
        return [
            'order_type' => OrderType::class,
            'status' => OrderStatus::class,
            'payment_status' => PaymentStatus::class,
            'payment_method' => PaymentMethod::class,
            'queue_number' => 'integer',
            'subtotal' => 'integer',
            'discount' => 'integer',
            'tax' => 'integer',
            'service_charge' => 'integer',
            'total' => 'integer',
            'paid_amount' => 'integer',
            'change_amount' => 'integer',
            'paid_at' => 'datetime',
            'completed_at' => 'datetime',
            'cancelled_at' => 'datetime',
        ];
    }

    /** @return HasMany<OrderItem, $this> */
    public function items(): HasMany
    {
        return $this->hasMany(OrderItem::class);
    }

    /** @return BelongsTo<User, $this> */
    public function cashier(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    /** @return BelongsTo<Shift, $this> */
    public function shift(): BelongsTo
    {
        return $this->belongsTo(Shift::class);
    }

    /** @return BelongsTo<Customer, $this> */
    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class);
    }

    /** @return BelongsTo<DiningTable, $this> */
    public function diningTable(): BelongsTo
    {
        return $this->belongsTo(DiningTable::class);
    }

    /** @return BelongsTo<Promo, $this> */
    public function promo(): BelongsTo
    {
        return $this->belongsTo(Promo::class);
    }

    public function isPaid(): bool
    {
        return $this->payment_status === PaymentStatus::Paid;
    }

    /** Pesanan masih bisa diubah (belum selesai/batal). */
    public function isOpen(): bool
    {
        return ! in_array($this->status, [OrderStatus::Completed, OrderStatus::Cancelled], true);
    }

    /**
     * Pesanan yang dihitung sebagai omzet: lunas dan tidak di-void.
     *
     * @param  Builder<Order>  $query
     * @return Builder<Order>
     */
    public function scopeRevenue(Builder $query): Builder
    {
        return $query->where('payment_status', PaymentStatus::Paid);
    }

    /**
     * Pesanan berjalan: belum selesai dan belum dibatalkan.
     *
     * @param  Builder<Order>  $query
     * @return Builder<Order>
     */
    public function scopeRunning(Builder $query): Builder
    {
        return $query->whereNotIn('status', [OrderStatus::Completed, OrderStatus::Cancelled]);
    }

    /**
     * @param  Builder<Order>  $query
     * @return Builder<Order>
     */
    public function scopeBetweenDates(Builder $query, string $from, string $to): Builder
    {
        return $query->whereBetween($query->qualifyColumn('created_at'), [
            \Illuminate\Support\Carbon::parse($from)->startOfDay(),
            \Illuminate\Support\Carbon::parse($to)->endOfDay(),
        ]);
    }
}
