<?php
declare(strict_types=1);
namespace SubsMan\Infrastructure\Persistence;

use SubsMan\Application\Access\{AccessRejected, Link, LinkPurpose, Role};
use SubsMan\Application\Port\LinkRepository;

final readonly class SqliteLinkRepository implements LinkRepository
{
    public function __construct(private SqlStatements $sql) {}

    #[\Override]
    public function add(Link $link): void
    {
        $this->sql->execute('links/add', [
            $link->hash, $link->purpose->value, $link->name, $link->role->value, (int)$link->share, $link->accountId, $link->createdBy, $link->expires,
        ]);
    }

    #[\Override]
    public function find(string $hash, int $now): ?Link
    {
        $row = $this->sql->execute('links/find', [$hash, $now])->fetch();
        return $row ? self::link($row) : null;
    }

    #[\Override]
    public function invitations(int $now): array
    {
        return array_map(self::link(...), array_values($this->sql->execute('links/invitations', [$now])->fetchAll()));
    }

    #[\Override]
    public function withdraw(string $hash): void { $this->sql->execute('links/withdraw', [$hash]); }

    #[\Override]
    public function consume(string $hash, \Closure $work): void
    {
        $this->sql->transaction(function () use ($hash, $work): void {
            // Deleting first takes the write lock, so a second request with the same link finds nothing.
            if ($this->sql->execute('links/remove', [$hash])->rowCount() === 0) { throw new AccessRejected('link.invalid'); }
            $work();
        });
    }

    #[\Override]
    public function dropResets(string $accountId): void { $this->sql->execute('links/drop-resets', [$accountId]); }

    #[\Override]
    public function expire(int $now): void { $this->sql->execute('links/expire', [$now]); }

    /** @param array<string, mixed> $row */
    private static function link(array $row): Link
    {
        return new Link(
            $row['hash'], LinkPurpose::from($row['purpose']), $row['name'], Role::from($row['role']), (bool)$row['share'], $row['account_id'], $row['created_by'], $row['expires'],
        );
    }
}
