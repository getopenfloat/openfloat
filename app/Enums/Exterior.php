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

    public function shortLabel(): string
    {
        return match ($this) {
            self::FactoryNew => 'FN',
            self::MinimalWear => 'MW',
            self::FieldTested => 'FT',
            self::WellWorn => 'WW',
            self::BattleScarred => 'BS',
        };
    }

    /** Inclusive lower float bound */
    public function minFloat(): float
    {
        return match ($this) {
            self::FactoryNew => 0.0,
            self::MinimalWear => 0.07,
            self::FieldTested => 0.15,
            self::WellWorn => 0.38,
            self::BattleScarred => 0.45,
        };
    }

    /** Upper float bound, actually owned by the next exterior except for Battle-Scarred */
    public function maxFloat(): float
    {
        return match ($this) {
            self::FactoryNew => 0.07,
            self::MinimalWear => 0.15,
            self::FieldTested => 0.38,
            self::WellWorn => 0.45,
            self::BattleScarred => 1.0,
        };
    }

    public function floatRange(): string
    {
        return sprintf('%.2f to %.2f', $this->minFloat(), $this->maxFloat());
    }

    /** Tailwind background class for wear dots and the wear bar */
    public function color(): string
    {
        return match ($this) {
            self::FactoryNew => 'bg-green-500',
            self::MinimalWear => 'bg-lime-400',
            self::FieldTested => 'bg-yellow-500',
            self::WellWorn => 'bg-orange-500',
            self::BattleScarred => 'bg-red-500',
        };
    }

    /** Exterior a float value falls into */
    public static function forFloat(float $value): self
    {
        foreach (self::cases() as $exterior) {
            if ($value < $exterior->maxFloat()) {
                return $exterior;
            }
        }

        return self::BattleScarred;
    }
}
