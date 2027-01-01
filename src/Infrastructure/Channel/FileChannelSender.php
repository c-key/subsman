<?php
declare(strict_types=1);
namespace SubsMan\Infrastructure\Channel;

use SubsMan\Application\Dto\Mail;
use SubsMan\Application\Port\{ChannelSender, MailSender};
use SubsMan\Application\Preference\Channel;

/** Development adapter: puts the messages next to the mails, nothing leaves the machine. */
final readonly class FileChannelSender implements ChannelSender
{
    public function __construct(private MailSender $files) {}

    #[\Override]
    public function send(Channel $channel, Mail $message): void { $this->files->send($channel->kind->value . ' ' . $channel->address, $message); }
}
