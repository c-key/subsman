<?php
declare(strict_types=1);
namespace SubsMan\Application\Dto;

use SubsMan\Domain\ValueObject\Day;

final readonly class DayRates
{
    /** @param array<string, string> $rates price of one euro by currency */
    public function __construct(public Day $day, public array $rates) {}
}
