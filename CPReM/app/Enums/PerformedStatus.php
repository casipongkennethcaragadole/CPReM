<?php

namespace App\Enums;

enum PerformedStatus: string
{
    case Yes = 'yes';
    case No  = 'no';
    case NA  = 'na';

    public function label(): string
    {
        return match($this) {
            self::Yes => 'Yes',
            self::No  => 'No',
            self::NA  => 'N/A',
        };
    }
}