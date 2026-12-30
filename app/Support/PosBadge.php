<?php

namespace App\Support;

use App\Enums\OrderStatus;
use App\Enums\PaymentStatus;
use App\Enums\ShiftStatus;
use App\Enums\SubscriptionStatus;
use App\Enums\TenantStatus;

/**
 * Badge status berwarna (HTML) untuk tabel dan halaman detail.
 */
final class PosBadge
{
    public static function order(?OrderStatus $status): string
    {
        return self::make($status?->label() ?? '-', match ($status) {
            OrderStatus::Pending => 'info',
            OrderStatus::Preparing => 'warning',
            OrderStatus::Ready => 'primary',
            OrderStatus::Completed => 'success',
            OrderStatus::Cancelled => 'danger',
            default => 'secondary',
        });
    }

    public static function payment(?PaymentStatus $status): string
    {
        return self::make($status?->label() ?? '-', match ($status) {
            PaymentStatus::Paid => 'success',
            PaymentStatus::Unpaid => 'warning',
            PaymentStatus::Void => 'danger',
            default => 'secondary',
        });
    }

    public static function shift(?ShiftStatus $status): string
    {
        return self::make($status?->label() ?? '-', $status === ShiftStatus::Open ? 'primary' : 'secondary');
    }

    public static function tenant(?TenantStatus $status): string
    {
        return self::make($status?->label() ?? '-', match ($status) {
            TenantStatus::Active => 'success',
            TenantStatus::Trial => 'info',
            TenantStatus::Expired => 'warning',
            TenantStatus::Suspended => 'danger',
            default => 'secondary',
        });
    }

    public static function subscription(?SubscriptionStatus $status): string
    {
        return self::make($status?->label() ?? '-', match ($status) {
            SubscriptionStatus::Pending => 'warning',
            SubscriptionStatus::Active => 'success',
            SubscriptionStatus::Rejected => 'danger',
            SubscriptionStatus::Expired => 'secondary',
            default => 'secondary',
        });
    }

    public static function make(string $label, string $color): string
    {
        $class = $color === 'secondary' ? 'badge badge-light' : "badge badge-light-{$color}";

        return '<span class="' . $class . ' fw-semibold">' . e($label) . '</span>';
    }

    /** Format rupiah: Rp22.000 */
    public static function rupiah(int|float|null $value): string
    {
        $n = (int) round((float) $value);

        return ($n < 0 ? '-Rp' : 'Rp') . number_format(abs($n), 0, ',', '.');
    }
}
