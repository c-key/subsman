<?php
declare(strict_types=1);
namespace SubsMan\Application\Port;

use SubsMan\Application\Access\Role;
use SubsMan\Application\Dto\{Account, LoginRecord, Origin};

interface UserRepository
{
    /** The first account always becomes an admin. */
    public function add(Account $account, string $hash): void;
    /** Remembers which admin invited the account, also after the admin has been removed. */
    public function setOrigin(string $id, string $adminId, int $now): void;
    /** @return array<string, Origin> by account, without those created on the command line */
    public function origins(): array;
    /** @return list<Account> */
    public function all(): array;
    public function get(string $id): ?Account;
    /**
     * Changes neither role nor block and ends open password links.
     * @param string|null $hash null keeps the password
     */
    public function update(Account $account, ?string $hash = null): void;
    /** Returns false instead of taking away the last active admin. */
    public function setAccess(string $id, Role $role, bool $blocked): bool;
    /** Ends shares and links of the account too. Returns false instead of removing the last active admin. */
    public function remove(string $id): bool;
    /** Null for blocked accounts, which ends their sessions. */
    public function credentials(string $id): ?LoginRecord;
    /** @param string $login email address or username */
    public function findLogin(string $login): ?LoginRecord;
    public function changeHash(string $id, string $hash): void;
    public function reserveAttempt(string $address, int $now): bool;
}
