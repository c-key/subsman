<?php
declare(strict_types=1);
namespace SubsMan\Infrastructure\Persistence;

use SubsMan\Application\Access\Role;
use SubsMan\Application\Dto\Account;

final class AccountRow
{
    /** @return list<Account> */
    public static function all(\PDOStatement $rows): array { return array_map(self::read(...), array_values($rows->fetchAll())); }

    /** @param array<string, mixed> $row */
    public static function read(array $row): Account
    {
        return new Account($row['id'], $row['email'], $row['username'], Role::from($row['role']), (bool)$row['blocked']);
    }
}
