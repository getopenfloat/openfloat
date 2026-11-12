<?php

namespace App\Enums;

enum SpecialVariant: string
{
    case Normal = 'normal';
    case StatTrak = 'stattrak';
    case Souvenir = 'souvenir';
    case Genuine = 'genuine';

    public function label(): string
    {
        return match ($this) {
            self::Normal => 'Normal',
            self::StatTrak => 'StatTrak™',
            self::Souvenir => 'Souvenir',
            self::Genuine => 'Genuine',
        };
    }
}
