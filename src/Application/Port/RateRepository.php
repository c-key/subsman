<?php
declare(strict_types=1);
namespace SubsMan\Application\Port;

use SubsMan\Application\Dto\DayRates;

/** Keeps the rates of every day they were published. */
interface RateRepository
{
    /** @param list<DayRates> $days */
    public function save(array $days): void;
    /** Null as long as no rates were loaded. */
    public function latest(): ?DayRates;
    /**
     * Weekends and holidays have the rates of the day before. Days after the latest rates or before the first are left out.
     * @param list<string> $days
     * @return array<string, array<string, string>> price of one euro by requested day and currency
     */
    public function on(array $days): array;
}
