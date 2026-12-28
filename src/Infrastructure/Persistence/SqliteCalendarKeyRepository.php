<?php
declare(strict_types=1);
namespace SubsMan\Infrastructure\Persistence;

use SubsMan\Application\Port\CalendarKeyRepository;

final readonly class SqliteCalendarKeyRepository implements CalendarKeyRepository
{
    public function __construct(private SqlStatements $sql) {}

    #[\Override]
    public function save(string $accountId, ?string $hash): void
    {
        $this->sql->execute('accounts/put-calendar', [$hash, $accountId]);
    }

    #[\Override]
    public function has(string $accountId): bool
    {
        return (bool)$this->sql->execute('accounts/has-calendar', [$accountId])->fetchColumn();
    }

    #[\Override]
    public function accountOf(string $hash): ?string
    {
        $id = $this->sql->execute('accounts/by-calendar', [$hash])->fetchColumn();
        return is_string($id) ? $id : null;
    }
}
