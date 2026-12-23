<?php

namespace App\Enums;

enum PaymentStatus: string
{
    case Pending = 'pending';
    case Paid = 'paid';
    case Failed = 'failed';
    case Refunded = 'refunded';

    public function label(): string
    {
        return match ($this) {
            self::Pending => 'Pending',
            self::Paid => 'Paid',
            self::Failed => 'Failed',
            self::Refunded => 'Refunded',
        };
    }

    public function badgeClasses(): string
    {
        return match ($this) {
            self::Pending => 'bg-amber-50 text-amber-800 border-amber-200',
            self::Paid => 'bg-emerald-50 text-emerald-800 border-emerald-200',
            self::Failed => 'bg-rose-50 text-rose-800 border-rose-200',
            self::Refunded => 'bg-slate-100 text-slate-700 border-slate-300',
        };
    }
}
