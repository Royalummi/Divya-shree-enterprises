<?php

namespace App\Enums;

enum ProductType: string
{
    case UsedPhone = 'used_phone';
    case RepairedPhone = 'repaired_phone';
    case Component = 'component';

    public function label(): string
    {
        return match ($this) {
            self::UsedPhone => 'Used Phone',
            self::RepairedPhone => 'Repaired Phone',
            self::Component => 'Mobile Component',
        };
    }

    public function pluralLabel(): string
    {
        return match ($this) {
            self::UsedPhone => 'Used Phones',
            self::RepairedPhone => 'Repaired Phones',
            self::Component => 'Mobile Components',
        };
    }

    public function isPhone(): bool
    {
        return $this === self::UsedPhone || $this === self::RepairedPhone;
    }
}
