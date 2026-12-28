<?php
declare(strict_types=1);
namespace SubsMan\Application\Port;

use SubsMan\Application\Dto\{Account, LoginRecord};

interface UserRepository
{
    public function add(Account $account, string $hash): void;
    /** @return list<Account> */
    public function all(): array;
    public function get(string $id): ?Account;
    /** @param string|null $hash null keeps the password */
    public function update(Account $account, ?string $hash = null): void;
    public function credentials(string $id): ?LoginRecord;
    /** @param string $login email address or username */
    public function findLogin(string $login): ?LoginRecord;
    public function changeHash(string $id, string $hash): void;
    public function reserveAttempt(string $address, int $now): bool;
}
