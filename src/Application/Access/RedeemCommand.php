<?php
declare(strict_types=1);
namespace SubsMan\Application\Access;

final readonly class RedeemCommand
{
    /** @param string $email with the username only used by invitations */
    public function __construct(
        #[\SensitiveParameter] public string $key,
        public string $email,
        public string $username,
        #[\SensitiveParameter] public string $password,
    ) {}
}
