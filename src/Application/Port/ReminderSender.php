<?php
declare(strict_types=1);
namespace SubsMan\Application\Port;

use SubsMan\Application\Dto\Reminder;

interface ReminderSender
{
    public function send(string $recipient, Reminder $reminder): void;
}
