<?php

namespace App\Enums;

enum ComponentType: string
{
    case Display = 'display';
    case Battery = 'battery';
    case ChargingPort = 'charging_port';
    case Camera = 'camera';
    case Housing = 'housing';
    case IcChip = 'ic_chip';
    case Other = 'other';

    public function label(): string
    {
        return match ($this) {
            self::Display => 'Display / Touch Assembly',
            self::Battery => 'Battery',
            self::ChargingPort => 'Charging Port / Flex',
            self::Camera => 'Camera Module',
            self::Housing => 'Back Glass / Housing',
            self::IcChip => 'Motherboard IC / Chip',
            self::Other => 'Other Spare Part',
        };
    }
}
