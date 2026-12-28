<?php
declare(strict_types=1);
namespace SubsMan\Domain\ValueObject;

/** When payments fall due. Without a cycle there is a single payment on the first day. */
final readonly class Billing
{
    public function __construct(public Day $first, public ?Cycle $cycle = null) {}

    /** @return iterable<Day> */
    public function dueFrom(Day $from): iterable
    {
        if ($this->cycle) { return $this->cycle->occurrences($this->first, $from); }
        return $this->first->isBefore($from) ? [] : [$this->first];
    }

    /** Last day covered by the payment due on the given day. */
    public function coveredUntil(Day $due): ?Day
    {
        if (!$this->cycle) { return null; }
        foreach ($this->cycle->occurrences($this->first, $due->plusDays(1)) as $next) { return $next->minus(1); }
        return null;
    }
}
