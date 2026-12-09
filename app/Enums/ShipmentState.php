<?php

namespace App\Enums;

enum ShipmentState: string
{
    case Pending = 'pending';
    case Created = 'created';
    case Manual = 'manual';
    case Failed = 'failed';
    case Unknown = 'unknown';

    /**
     * @return list<string>
     */
    public static function values(): array
    {
        return array_column(self::cases(), 'value');
    }
}
