<?php

namespace App\Enums;

enum OrderStatus: string
{
    case PendingPayment = 'pending_payment';
    case Confirmed = 'confirmed';
    case Packed = 'packed';
    case Shipped = 'shipped';
    case Delivered = 'delivered';
    case Cancelled = 'cancelled';

    public function label(): string
    {
        return match ($this) {
            self::PendingPayment => 'Pending Payment',
            self::Confirmed => 'Confirmed',
            self::Packed => 'Packed',
            self::Shipped => 'Shipped',
            self::Delivered => 'Delivered',
            self::Cancelled => 'Cancelled',
        };
    }

    public function badgeClasses(): string
    {
        return match ($this) {
            self::PendingPayment => 'bg-amber-50 text-amber-800 border-amber-200',
            self::Confirmed => 'bg-sky-50 text-sky-800 border-sky-200',
            self::Packed => 'bg-indigo-50 text-indigo-800 border-indigo-200',
            self::Shipped => 'bg-cyan-50 text-cyan-800 border-cyan-200',
            self::Delivered => 'bg-emerald-50 text-emerald-800 border-emerald-200',
            self::Cancelled => 'bg-rose-50 text-rose-800 border-rose-200',
        };
    }
}
