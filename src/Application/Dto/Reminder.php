<?php
declare(strict_types=1);
namespace SubsMan\Application\Dto;

use SubsMan\Domain\ValueObject\Day;

final readonly class Reminder
{
    /** @param int $lead the lead time in days that is due */
    public function __construct(public string $key, public string $name, public string $kind, public Day $date, public int $lead) {}
}
