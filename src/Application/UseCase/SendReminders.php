<?php
declare(strict_types=1);
namespace SubsMan\Application\UseCase;

use SubsMan\Application\Dto\Mail;
use SubsMan\Application\Port\{MailSender, ReminderSchedule};
use SubsMan\Domain\ValueObject\Day;

final readonly class SendReminders
{
    public function __construct(private ReminderSchedule $schedule, private MailSender $sender) {}

    /** @param string|null $owner name of the account the contracts belong to, unless it is the recipient */
    public function run(string $recipient, Day $today, ?string $owner = null): int
    {
        $count = 0;
        foreach ($this->schedule->reminders($today) as $reminder) {
            if ($this->schedule->wasSent($reminder)) { continue; }
            $this->sender->send($recipient, Mail::reminder($reminder, $owner));
            $this->schedule->markSent($reminder);
            ++$count;
        }
        return $count;
    }
}
