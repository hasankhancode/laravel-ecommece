<?php

namespace App\Enums;

enum CourierDriver: string
{
    case Pathao = 'pathao';
    case Steadfast = 'steadfast';
    case Manual = 'manual';

    /**
     * @return list<string>
     */
    public static function values(): array
    {
        return array_column(self::cases(), 'value');
    }
}
