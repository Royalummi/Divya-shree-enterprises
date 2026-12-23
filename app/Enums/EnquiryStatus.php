<?php

namespace App\Enums;

enum EnquiryStatus: string
{
    case New = 'new';
    case Contacted = 'contacted';
    case Quoted = 'quoted';
    case Closed = 'closed';
    case Cancelled = 'cancelled';

    public function label(): string
    {
        return match ($this) {
            self::New => 'New',
            self::Contacted => 'In Review',
            self::Quoted => 'Quoted',
            self::Closed => 'Closed',
            self::Cancelled => 'Cancelled',
        };
    }

    public function badgeClasses(): string
    {
        return match ($this) {
            self::New => 'bg-amber-50 text-amber-800 border-amber-200',
            self::Contacted => 'bg-sky-50 text-sky-800 border-sky-200',
            self::Quoted => 'bg-indigo-50 text-indigo-800 border-indigo-200',
            self::Closed => 'bg-emerald-50 text-emerald-800 border-emerald-200',
            self::Cancelled => 'bg-rose-50 text-rose-800 border-rose-200',
        };
    }
}
