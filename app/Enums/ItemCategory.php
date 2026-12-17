<?php

namespace App\Enums;

enum ItemCategory: string
{
    case Jasa = 'jasa';
    case Sparepart = 'sparepart';

    public function label(): string
    {
        return match ($this) {
            self::Jasa => 'Jasa',
            self::Sparepart => 'Sparepart',
        };
    }

    public function badgeClass(): string
    {
        return match ($this) {
            self::Jasa => 'bg-violet-100 text-violet-800 border-violet-200',
            self::Sparepart => 'bg-amber-100 text-amber-800 border-amber-200',
        };
    }
}
