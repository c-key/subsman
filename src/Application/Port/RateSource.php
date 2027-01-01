<?php
declare(strict_types=1);
namespace SubsMan\Application\Port;

use SubsMan\Application\Dto\DayRates;
use SubsMan\Domain\ValueObject\Day;

interface RateSource
{
    /**
     * Days without rates are missing, days before `$from` may be included.
     * @return list<DayRates>
     */
    public function fetch(Day $from, Day $to): array;
}
