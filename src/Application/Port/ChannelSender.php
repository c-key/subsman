<?php
declare(strict_types=1);
namespace SubsMan\Application\Port;

use SubsMan\Application\Dto\Mail;
use SubsMan\Application\Preference\Channel;

interface ChannelSender
{
    /** Throws when the other side does not accept the message. */
    public function send(Channel $channel, Mail $message): void;
}
