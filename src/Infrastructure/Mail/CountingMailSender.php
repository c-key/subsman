<?php
declare(strict_types=1);
namespace SubsMan\Infrastructure\Mail;

use SubsMan\Application\Dto\Mail;
use SubsMan\Application\Port\MailSender;

/** Also counts the mails that left before another one failed. */
final class CountingMailSender implements MailSender
{
    public private(set) int $sent = 0;

    public function __construct(private readonly MailSender $sender) {}

    #[\Override]
    public function send(string $recipient, Mail $mail): void
    {
        $this->sender->send($recipient, $mail);
        ++$this->sent;
    }
}
