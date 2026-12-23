<?php

namespace App\Enums;

enum GstType: string
{
    case CgstSgst = 'cgst_sgst';
    case Igst = 'igst';

    public function label(): string
    {
        return match ($this) {
            self::CgstSgst => 'CGST + SGST (Intra-State)',
            self::Igst => 'IGST (Inter-State)',
        };
    }
}
