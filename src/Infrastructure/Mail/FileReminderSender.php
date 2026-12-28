<?php
declare(strict_types=1);
namespace SubsMan\Infrastructure\Mail;

use SubsMan\Application\Dto\Reminder;
use SubsMan\Application\Port\ReminderSender;

/** Development adapter: stores each mail as a file, nothing leaves the machine. */
final readonly class FileReminderSender implements ReminderSender
{
    public function __construct(private string $directory) {}

    #[\Override]
    public function send(string $recipient, Reminder $reminder): void
    {
        if (!is_dir($this->directory) && !mkdir($this->directory, 0700, true)) {
            throw new \RuntimeException('Postausgang kann nicht angelegt werden.');
        }
        $text = new ReminderText($reminder);
        $file = sprintf('%s/%s-%s.txt', $this->directory, gmdate('Ymd-His'), bin2hex(random_bytes(4)));
        if (file_put_contents($file, "An: $recipient\nBetreff: $text->subject\n\n$text->body", LOCK_EX) === false) {
            throw new \RuntimeException('E-Mail kann nicht abgelegt werden.');
        }
    }
}
