<?php
declare(strict_types=1);
namespace SubsMan\Application\UseCase;

use SubsMan\Application\Port\{RateRepository, RateSource};
use SubsMan\Domain\ValueObject\Day;

final readonly class UpdateRates
{
    /** The European Central Bank publishes rates since this year. */
    private const string FIRST = '1999-01-01';

    public function __construct(private RateSource $source, private RateRepository $rates) {}

    /**
     * Continues with the month of the last known rates. Each year is stored on its own, so an aborted run can be repeated.
     * @return ?Day day of the latest rates, null if there are none
     */
    public function run(Day $today, bool $all = false): ?Day
    {
        $known = $all ? null : $this->rates->latest();
        $from = new Day($known ? substr($known->day->value, 0, 7) . '-01' : self::FIRST);
        while (!$today->isBefore($from)) {
            $next = new Day(sprintf('%04d-01-01', (int)substr($from->value, 0, 4) + 1));
            $this->rates->save($this->source->fetch($from, $today->isBefore($next) ? $today : $next->minus(1)));
            $from = $next;
        }
        return $this->rates->latest()?->day;
    }
}
