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
    /** @return bool false for an unknown email address */
    public function rename(string $email, string $username): bool;
    /** @param string $login email address or username */
    public function findLogin(string $login): ?LoginRecord;
    public function changeHash(string $id, string $hash): void;
    public function reserveAttempt(string $address, int $now): bool;
}
