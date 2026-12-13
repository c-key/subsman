<?php
declare(strict_types=1);
namespace Vertragsplaner\Application\UseCase;

use Vertragsplaner\Application\Port\{ReminderSchedule, ReminderSender};
use Vertragsplaner\Domain\ValueObject\Day;

final readonly class SendReminders
{
    public function __construct(private ReminderSchedule $schedule, private ReminderSender $sender) {}

    public function run(string $recipient, Day $today): int
    {
        $count = 0;
        foreach ($this->schedule->reminders($today) as $reminder) {
            if ($reminder->notifyOn->value > $today->value || $this->schedule->wasSent($reminder->key)) { continue; }
            $this->sender->send($recipient, $reminder);
            $this->schedule->markSent($reminder->key);
            ++$count;
        }
        return $count;
    }
}
