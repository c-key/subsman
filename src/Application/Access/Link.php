<?php
declare(strict_types=1);
namespace SubsMan\Application\Access;

/** Works once and until it expires. */
final readonly class Link
{
    /**
     * @param string $hash of the key, only the address contains the key itself
     * @param string $name of the invited person or the account
     * @param bool $share whether the new account may see the contracts of the inviting one
     * @param string|null $accountId whose password is set, null for invitations
     * @param string|null $createdBy null for password links
     */
    public function __construct(
        public string $hash,
        public LinkPurpose $purpose,
        public string $name,
        public Role $role,
        public bool $share,
        public ?string $accountId,
        public ?string $createdBy,
        public int $expires,
    ) {}
}
