<?php
declare(strict_types=1);
namespace SubsMan\Application\Port;

use SubsMan\Application\Dto\Reminder;
use SubsMan\Domain\ValueObject\Day;

interface ReminderSchedule
{
    /** @return iterable<Reminder> whose lead time is reached */
    public function reminders(Day $today): iterable;
    /** Whether this reminder or a later one for the same date has been sent. */
    public function wasSent(Reminder $reminder): bool;
    public function markSent(Reminder $reminder): void;
}
