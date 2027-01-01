<?php
declare(strict_types=1);
namespace SubsMan\Application\Access;

/** The reason reaches the client. */
final class AccessRejected extends \RuntimeException
{
    /** @param 'link.invalid'|'user.missing'|'user.last_admin'|'share.unknown'|'mail.unavailable'|'mail.failed'|'channel.failed' $reason */
    public function __construct(public readonly string $reason) { parent::__construct($reason); }
}
