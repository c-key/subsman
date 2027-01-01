<?php
declare(strict_types=1);
namespace SubsMan\Infrastructure\Mail;

use SubsMan\Application\Dto\Mail;
use SubsMan\Application\Port\{ChannelSender, MailSender};
use SubsMan\Application\Preference\Channel;

/** Uses the channel of the account. When it fails the mailbox gets the message, so no deadline is missed. */
final readonly class ChannelMailSender implements MailSender
{
    /** @param \Closure(): ?Channel $channel null for accounts that want mails */
    public function __construct(private \Closure $channel, private ChannelSender $channels, private MailSender $mails) {}

    #[\Override]
    public function send(string $recipient, Mail $mail): void
    {
        $channel = ($this->channel)();
        if ($channel) {
            try {
                $this->channels->send($channel, $mail);
                return;
            } catch (\Throwable) { $mail = $mail->insteadOf($channel->kind); }
        }
        $this->mails->send($recipient, $mail);
    }
}
