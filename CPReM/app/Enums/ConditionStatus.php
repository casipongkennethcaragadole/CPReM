<?php

namespace App\Enums;

enum ConditionStatus: string
{
    case Good       = 'good';
    case WithIssue  = 'with_issue';
    case Defective  = 'defective';
    case NA         = 'na';

    public function label(): string
    {
        return match($this) {
            self::Good      => 'Good',
            self::WithIssue => 'w/ Issue',
            self::Defective => 'Defective',
            self::NA        => 'N/A',
        };
    }
}