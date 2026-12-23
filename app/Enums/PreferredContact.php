<?php

namespace App\Enums;

enum PreferredContact: string
{
    case Phone = 'phone';
    case WhatsApp = 'whatsapp';
    case Email = 'email';

    public function label(): string
    {
        return match ($this) {
            self::Phone => 'Phone Call',
            self::WhatsApp => 'WhatsApp',
            self::Email => 'Email',
        };
    }
}
