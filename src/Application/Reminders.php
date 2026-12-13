<?php
declare(strict_types=1);
namespace Vertragsplaner\Application;

use Vertragsplaner\Domain\Day;

final readonly class Reminder
{
    public function __construct(public string $key, public string $name, public string $kind, public Day $date, public Day $notifyOn) {}
}

interface ReminderSchedule
{
    /** @return iterable<Reminder> */
    public function reminders(Day $today): iterable;
    public function wasSent(string $key): bool;
    public function markSent(string $key): void;
}

interface ReminderSender
{
    public function send(string $recipient, Reminder $reminder): void;
}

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
