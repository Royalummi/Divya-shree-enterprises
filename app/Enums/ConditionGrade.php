<?php

namespace App\Enums;

enum ConditionGrade: string
{
    case Mint = 'mint';
    case Good = 'good';
    case Fair = 'fair';
    case Refurbished = 'refurbished';

    public function label(): string
    {
        return match ($this) {
            self::Mint => 'Mint',
            self::Good => 'Good',
            self::Fair => 'Fair',
            self::Refurbished => 'Refurbished',
        };
    }

    public function description(): string
    {
        return match ($this) {
            self::Mint => 'Like-new appearance with minimal to no visible wear.',
            self::Good => 'Light everyday wear, 100% functionally tested.',
            self::Fair => 'Visible cosmetic marks, fully tested and working.',
            self::Refurbished => 'Professionally repaired and multi-point verified.',
        };
    }
}
