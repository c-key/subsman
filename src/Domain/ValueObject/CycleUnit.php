<?php
declare(strict_types=1);
namespace SubsMan\Domain\ValueObject;

enum CycleUnit: string
{
    case Day = 'day';
    case Week = 'week';
    case Month = 'month';
    case Year = 'year';

    public function limit(): int
    {
        return match ($this) { self::Day => 366, self::Week => 104, self::Month => 120, self::Year => 10 };
    }
}
