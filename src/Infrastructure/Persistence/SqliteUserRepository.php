<?php
declare(strict_types=1);
namespace SubsMan\Infrastructure\Persistence;

use PDO;
use SubsMan\Application\Access\Role;
use SubsMan\Application\Dto\{Account, LoginRecord, Origin};
use SubsMan\Application\Exception\AccountRejected;
use SubsMan\Application\Port\UserRepository;

final readonly class SqliteUserRepository implements UserRepository
{
    private SqlStatements $sql;

    public function __construct(PDO $db) { $this->sql = new SqlStatements($db); }

    #[\Override]
    public function add(Account $account, string $hash): void
    {
        $this->store('insert', [$account->id, strtolower(trim($account->email)), $hash, $account->username, $account->role->value]);
    }

    #[\Override]
    public function setOrigin(string $id, string $adminId, int $now): void
    {
        $this->sql->execute('accounts/set-origin', ['id' => $id, 'admin' => $adminId, 'now' => $now]);
    }

    #[\Override]
    public function origins(): array
    {
        return array_map(static fn(array $row): Origin => new Origin($row['name'], $row['invited_at']), array_column($this->execute('origins')->fetchAll(), null, 'id'));
    }

    #[\Override]
    public function all(): array
    {
        return AccountRow::all($this->execute('list'));
    }

    #[\Override]
    public function get(string $id): ?Account
    {
        $row = $this->execute('get', [$id])->fetch();
        return $row ? AccountRow::read($row) : null;
    }

    #[\Override]
    public function update(Account $account, ?string $hash = null): void
    {
        $this->store('update', [$account->email, $account->username, $hash, $account->id]);
        $this->sql->execute('links/drop-resets', [$account->id]);
    }

    #[\Override]
    public function setAccess(string $id, Role $role, bool $blocked): bool
    {
        return $this->sql->execute('accounts/set-access', ['id' => $id, 'role' => $role->value, 'blocked' => (int)$blocked])->rowCount() > 0;
    }

    #[\Override]
    public function remove(string $id): bool
    {
        return $this->sql->execute('accounts/remove', ['id' => $id])->rowCount() > 0;
    }

    #[\Override]
    public function credentials(string $id): ?LoginRecord
    {
        $row = $this->execute('credentials', [$id])->fetch();
        return $row ? new LoginRecord($row['id'], $row['hash'], (bool)$row['blocked']) : null;
    }

    #[\Override]
    public function findLogin(string $login): ?LoginRecord
    {
        $row = $this->execute('login', [strtolower(trim($login)), trim($login)])->fetch();
        return $row ? new LoginRecord($row['id'], $row['hash'], (bool)$row['blocked']) : null;
    }

    #[\Override]
    public function changeHash(string $id, string $hash): void
    {
        $this->execute('rehash', [$hash, $id]);
    }

    #[\Override]
    public function reserveAttempt(string $address, int $now): bool
    {
        $this->execute('expire', [$now]);
        $query = $this->execute('reserve', [$address, $now + 600]);
        try { return $query->fetchColumn() !== false; }
        finally { $query->closeCursor(); }
    }

    /** @param list<string|null> $params */
    private function store(string $name, array $params): void
    {
        try { $this->execute($name, $params); }
        catch (\PDOException $e) {
            if (!str_contains($e->getMessage(), 'UNIQUE constraint failed')) { throw $e; }
            throw new AccountRejected('taken', str_contains($e->getMessage(), 'accounts.username') ? 'username' : 'email');
        }
    }

    /** @param list<int|string|null> $params */
    private function execute(string $name, array $params = []): \PDOStatement
    {
        return $this->sql->execute('accounts/' . $name, $params);
    }
}
