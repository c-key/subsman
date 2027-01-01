<?php
declare(strict_types=1);
namespace SubsMan\Domain\ValueObject;

/** A calendar interval such as "every 3 months". */
final readonly class Cycle
{
    public function __construct(public int $count, public CycleUnit $unit)
    {
        if ($count < 1 || $count > $unit->limit()) { throw new \InvalidArgumentException('Ungültiges Intervall.'); }
    }

    /** Always counts from the anchor, so the 31st returns after a short month. */
    public function shift(Day $anchor, int $times): Day
    {
        $steps = $this->count * $times;
        return match ($this->unit) {
            CycleUnit::Day => $anchor->plusDays($steps),
            CycleUnit::Week => $anchor->plusDays($steps * 7),
            CycleUnit::Month => $anchor->plusMonths($steps),
            CycleUnit::Year => $anchor->plusMonths($steps * 12),
        };
    }

    /** @return \Generator<int, Day> unbounded, starting with the first occurrence on or after $from */
    public function occurrences(Day $anchor, Day $from): \Generator
    {
        $longestStep = $this->count * match ($this->unit) {
            CycleUnit::Day => 1, CycleUnit::Week => 7, CycleUnit::Month => 31, CycleUnit::Year => 366,
        };
        $index = max(0, intdiv($anchor->daysUntil($from), $longestStep));
        while ($this->shift($anchor, $index)->isBefore($from)) { ++$index; }
        while (true) { yield $this->shift($anchor, $index++); }
    }

    public function timesPerYear(): float
    {
        return match ($this->unit) {
            CycleUnit::Day => 365.0, CycleUnit::Week => 365.0 / 7.0, CycleUnit::Month => 12.0, CycleUnit::Year => 1.0,
        } / (float)$this->count;
    }
}
