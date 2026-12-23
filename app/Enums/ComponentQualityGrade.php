<?php

namespace App\Enums;

enum ComponentQualityGrade: string
{
    case Oem = 'oem';
    case OriginalPull = 'original_pull';
    case AftermarketA = 'aftermarket_a';
    case Standard = 'standard';

    public function label(): string
    {
        return match ($this) {
            self::Oem => 'OEM Service Pack',
            self::OriginalPull => 'Original Pull',
            self::AftermarketA => 'Grade A+ Aftermarket',
            self::Standard => 'Standard Replacement',
        };
    }
}
