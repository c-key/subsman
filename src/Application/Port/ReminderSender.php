<?php
declare(strict_types=1);
namespace Vertragsplaner\Application\Port;

use Vertragsplaner\Application\Dto\Reminder;

interface ReminderSender
{
    public function send(string $recipient, Reminder $reminder): void;
}
