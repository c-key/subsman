<?php
declare(strict_types=1);
namespace SubsMan\Application\Preference;

enum ChannelKind: string
{
    case Ntfy = 'ntfy';
    case Webhook = 'webhook';
}
