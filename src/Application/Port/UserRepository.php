<?php
declare(strict_types=1);
namespace SubsMan\Application\Port;

use SubsMan\Application\Dto\{Account, LoginRecord};

interface UserRepository
{
    public function add(Account $account, string $hash): void;
    /** @return list<Account> */
    public function all(): array;
    public function findLogin(string $email): ?LoginRecord;
    public function changeHash(string $id, string $hash): void;
    public function reserveAttempt(string $address, int $now): bool;
}
