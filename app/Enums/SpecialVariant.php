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

    public function color(): string
    {
        return match ($this) {
            self::Normal => '',
            self::StatTrak => 'text-orange-700 dark:text-orange-400',
            self::Souvenir => 'text-yellow-600 dark:text-yellow-400',
            self::Genuine => 'text-emerald-700 dark:text-emerald-400',
        };
    }
}
