<?php

namespace App\Enums;

enum Exterior: string
{
    case FactoryNew = 'factory_new';
    case MinimalWear = 'minimal_wear';
    case FieldTested = 'field_tested';
    case WellWorn = 'well_worn';
    case BattleScarred = 'battle_scarred';

    public function label(): string
    {
        return match ($this) {
            self::FactoryNew => 'Factory New',
            self::MinimalWear => 'Minimal Wear',
            self::FieldTested => 'Field-Tested',
            self::WellWorn => 'Well-Worn',
            self::BattleScarred => 'Battle-Scarred',
        };
    }
}
