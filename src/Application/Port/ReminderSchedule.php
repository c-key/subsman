<?php
declare(strict_types=1);
namespace Vertragsplaner\Application\Port;

use Vertragsplaner\Application\Dto\Reminder;
use Vertragsplaner\Domain\ValueObject\Day;

interface ReminderSchedule
{
    /** @return iterable<Reminder> */
    public function reminders(Day $today): iterable;
    public function wasSent(string $key): bool;
    public function markSent(string $key): void;
}
