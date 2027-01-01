<?php
declare(strict_types=1);
namespace SubsMan\Domain\ValueObject;

use SubsMan\Domain\Exception\InvalidValue;

/** How many days before a date reminders are due. */
final readonly class LeadDays
{
    public const int LIMIT = 5;
    /** @var non-empty-list<int> earliest reminder first */
    public array $days;

    public function __construct(int ...$days)
    {
        $days = array_values(array_unique($days));
        rsort($days);
        if ($days === [] || count($days) > self::LIMIT || max($days) > 365 || min($days) < 0) { throw new InvalidValue('leadDays'); }
        $this->days = $days;
    }

    /** The latest reminder that is due, so a missed earlier one is not sent in addition. */
    public function due(Day $date, Day $today): ?int
    {
        return array_find(array_reverse($this->days), static fn(int $days): bool => !$today->isBefore($date->minus($days)));
    }
}
