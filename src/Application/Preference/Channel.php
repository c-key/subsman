<?php
declare(strict_types=1);
namespace SubsMan\Application\Preference;

use SubsMan\Application\Exception\AccountRejected;

/** Where reminders go instead of the mailbox. */
final readonly class Channel
{
    public function __construct(public ChannelKind $kind, #[\SensitiveParameter] public string $address)
    {
        // ntfy names the topic in the path and allows 64 characters for it.
        $path = match ($kind) {
            ChannelKind::Ntfy => '(?:/[A-Za-z0-9_-]+)*/[A-Za-z0-9_-]{1,64}',
            ChannelKind::Webhook => '(?:[/?][^\s#]*)?',
        };
        if (strlen($address) > 1000 || !preg_match('~\Ahttps://[A-Za-z0-9.-]+(?::\d{1,5})?' . $path . '\z~', $address)) { throw new AccountRejected('invalid', 'channel'); }
    }
}
