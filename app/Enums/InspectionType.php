<?php

namespace App\Enums;

enum InspectionType: string
{
    case PreRental = 'pre_rental';
    case PostRental = 'post_rental';

    public function label(): string
    {
        return match ($this) {
            self::PreRental => 'Sebelum Sewa',
            self::PostRental => 'Sesudah Sewa',
        };
    }

    /**
     * @return list<string>
     */
    public static function values(): array
    {
        return array_column(self::cases(), 'value');
    }
}
