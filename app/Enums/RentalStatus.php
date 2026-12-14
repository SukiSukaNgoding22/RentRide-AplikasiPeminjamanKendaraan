<?php

namespace App\Enums;

enum RentalStatus: string
{
    case Scheduled = 'scheduled';
    case Ongoing = 'ongoing';
    case Returned = 'returned';

    public function label(): string
    {
        return match ($this) {
            self::Scheduled => 'Terjadwal',
            self::Ongoing => 'Sedang Disewa',
            self::Returned => 'Dikembalikan',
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
