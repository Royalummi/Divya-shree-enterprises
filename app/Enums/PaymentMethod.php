<?php

namespace App\Enums;

enum PaymentMethod: string
{
    case Razorpay = 'razorpay';

    public function label(): string
    {
        return match ($this) {
            self::Razorpay => 'Razorpay (UPI / Cards / NetBanking)',
        };
    }
}
