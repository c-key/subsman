<?php
declare(strict_types=1);
namespace SubsMan\Infrastructure\Mail;

use SubsMan\Application\Dto\Reminder;

/** Subject and body shared by all mail adapters. */
final readonly class ReminderText
{
    public string $subject;
    public string $body;

    public function __construct(Reminder $reminder)
    {
        $date = implode('.', array_reverse(explode('-', $reminder->date->value)));
        $this->subject = 'SubsMan: ' . $reminder->kind . ' am ' . $date;
        $this->body = $reminder->name . "\n" . $reminder->kind . ' am ' . $date . "\n";
    }
}
