<?php
declare(strict_types=1);
namespace SubsMan\Domain\ValueObject;

use SubsMan\Domain\Exception\InvalidValue;

/**
 * Renewal date is the first day of the next contract term. The cancellation deadline is either
 * entered for the current term or derived from the notice period. This is a planning aid, not legal advice.
 */
final readonly class Renewal
{
    public function __construct(
        public ?Day $date = null,
        public ?Cycle $term = null,
        public ?Cycle $notice = null,
        public ?Day $cancelBy = null,
    ) {
        if (!$date && $term) { throw new InvalidValue('renewal', 'Verlängerungsdauer ohne Verlängerungstermin.'); }
        if (!$date && $notice) { throw new InvalidValue('renewal', 'Kündigungsfrist ohne Verlängerungstermin.'); }
        if ($date && $cancelBy && $date->isBefore($cancelBy)) { throw new InvalidValue('cancelBy', 'Kündigungstermin nach Verlängerung.'); }
    }

    public function next(Day $today): ?Day
    {
        foreach ($this->from($today) as $date) { return $date; }
        return null;
    }

    public function nextDeadline(Day $today): ?Day { return $this->reachable($today)[0] ?? null; }

    /** Last day before the first renewal that can still be prevented on the given day. */
    public function earliestEnd(Day $today): ?Day
    {
        $renewal = $this->reachable($today)[1] ?? null;
        return $renewal?->minus(1);
    }

    /** @return array{Day, ?Day}|null deadline and the renewal it belongs to */
    private function reachable(Day $today): ?array
    {
        if ($this->cancelBy && !$this->cancelBy->isBefore($today)) { return [$this->cancelBy, $this->date]; }
        if (!$this->notice) { return null; }
        foreach ($this->from($today) as $date) {
            // An entered deadline replaces the derived one for the first term.
            if ($this->cancelBy && $date->value === $this->date?->value) { continue; }
            $deadline = $this->notice->shift($date, -1)->minus(1);
            if (!$deadline->isBefore($today)) { return [$deadline, $date]; }
        }
        return null;
    }

    /** @return iterable<Day> */
    private function from(Day $today): iterable
    {
        if (!$this->date) { return []; }
        return (new Billing($this->date, $this->term))->dueFrom($today);
    }
}
