<?php

namespace App\Enums;

enum EnquirySource: string
{
    case SingleProduct = 'single_product';
    case EnquiryCart = 'enquiry_cart';
    case General = 'general';

    public function label(): string
    {
        return match ($this) {
            self::SingleProduct => 'Quick Enquiry',
            self::EnquiryCart => 'Enquiry Cart',
            self::General => 'General Contact',
        };
    }
}
