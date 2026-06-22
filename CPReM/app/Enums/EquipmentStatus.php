<?php

namespace App\Enums;

enum EquipmentStatus: string
{
    case Serviceable          = 'serviceable';
    case ForRepair            = 'for_repair';
    case ForPartsReplacement  = 'for_parts_replacement';
    case Unserviceable        = 'unserviceable';

    public function label(): string
    {
        return match($this) {
            self::Serviceable         => 'Serviceable (Good Working Condition)',
            self::ForRepair           => 'For Repair',
            self::ForPartsReplacement => 'For Parts Replacement',
            self::Unserviceable       => 'Unserviceable (Beyond Repair/For Disposal)',
        };
    }
}