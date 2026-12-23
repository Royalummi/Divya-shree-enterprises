<?php

namespace App\Enums;

enum InventoryUnitStatus: string
{
    case Available = 'available';
    case Reserved = 'reserved';
    case Sold = 'sold';
    case Defective = 'defective';
    case Returned = 'returned';

    public function label(): string
    {
        return match ($this) {
            self::Available => 'Available',
            self::Reserved => 'Reserved (Checkout)',
            self::Sold => 'Sold',
            self::Defective => 'Defective / Quarantine',
            self::Returned => 'Returned',
        };
    }

    public function badgeClasses(): string
    {
        return match ($this) {
            self::Available => 'bg-emerald-50 text-emerald-800 border-emerald-200',
            self::Reserved => 'bg-amber-50 text-amber-800 border-amber-200',
            self::Sold => 'bg-slate-100 text-slate-800 border-slate-300',
            self::Defective => 'bg-rose-50 text-rose-800 border-rose-200',
            self::Returned => 'bg-sky-50 text-sky-800 border-sky-200',
        };
    }
}
