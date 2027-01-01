<?php
declare(strict_types=1);
namespace SubsMan\Infrastructure\Persistence;

use SubsMan\Application\Port\ShareRepository;

final readonly class SqliteShareRepository implements ShareRepository
{
    public function __construct(private SqlStatements $sql) {}

    #[\Override]
    public function add(string $ownerId, string $viewerId): void { $this->sql->execute('shares/add', [$ownerId, $viewerId]); }

    #[\Override]
    public function remove(string $ownerId, string $viewerId): void { $this->sql->execute('shares/remove', [$ownerId, $viewerId]); }

    #[\Override]
    public function viewers(string $ownerId): array { return AccountRow::all($this->sql->execute('shares/viewers', [$ownerId])); }

    #[\Override]
    public function owners(string $viewerId): array { return AccountRow::all($this->sql->execute('shares/owners', [$viewerId])); }

    #[\Override]
    public function setReminders(string $ownerId, string $viewerId, bool $wanted): void { $this->sql->execute('shares/set-reminders', [(int)$wanted, $ownerId, $viewerId]); }

    #[\Override]
    public function reminding(string $viewerId): array { return AccountRow::all($this->sql->execute('shares/reminding', [$viewerId])); }
}
