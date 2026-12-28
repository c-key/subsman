<?php
declare(strict_types=1);
namespace SubsMan\Application\Account;

final readonly class ChangeAccountCommand
{
    /**
     * @param string $newPassword empty to keep the current one
     * @param string $currentPassword only checked for a new address or password
     */
    public function __construct(
        public string $id,
        public string $email,
        public string $username,
        #[\SensitiveParameter] public string $newPassword,
        #[\SensitiveParameter] public string $currentPassword,
    ) {}
}
