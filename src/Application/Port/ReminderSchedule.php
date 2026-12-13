<?php
declare(strict_types=1);
namespace SubsMan\Application\Port;

use SubsMan\Application\Dto\Reminder;
use SubsMan\Domain\ValueObject\Day;

interface ReminderSchedule
{
    /** @return iterable<Reminder> */
    public function reminders(Day $today): iterable;
    public function wasSent(string $key): bool;
    public function markSent(string $key): void;
}
