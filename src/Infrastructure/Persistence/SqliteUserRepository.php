<?php
declare(strict_types=1);
namespace SubsMan\Infrastructure\Persistence;

use PDO;
use SubsMan\Application\Dto\{Account, LoginRecord};
use SubsMan\Application\Port\UserRepository;

final readonly class SqliteUserRepository implements UserRepository
{
    public function __construct(private PDO $db) {}

    #[\Override]
    public function add(Account $account, string $hash): void
    {
        $this->execute('insert', [$account->id, strtolower(trim($account->email)), $hash, $account->username]);
    }

    #[\Override]
    public function all(): array
    {
        $accounts = [];
        foreach ($this->execute('list') as $row) { $accounts[] = self::account($row); }
        return $accounts;
    }

    #[\Override]
    public function get(string $id): ?Account
    {
        $row = $this->execute('get', [$id])->fetch();
        return $row ? self::account($row) : null;
    }

    #[\Override]
    public function rename(string $email, string $username): bool
    {
        Account::assertUsername($username);
        return $this->execute('rename', [$username, strtolower(trim($email))])->rowCount() === 1;
    }

    #[\Override]
    public function findLogin(string $login): ?LoginRecord
    {
        $row = $this->execute('login', [strtolower(trim($login)), trim($login)])->fetch();
        return $row ? new LoginRecord($row['id'], $row['hash']) : null;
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

    /** @param array<string, mixed> $row */
    private static function account(array $row): Account { return new Account($row['id'], $row['email'], $row['username']); }

    /** @param list<int|string|null> $params */
    private function execute(string $name, array $params = []): \PDOStatement
    {
        $sql = file_get_contents(dirname(__DIR__, 3) . '/sql/accounts/' . $name . '.sql');
        if ($sql === false) { throw new \RuntimeException('Kontenabfrage fehlt.'); }
        $statement = $this->db->prepare($sql);
        $statement->execute($params);
        return $statement;
    }
}
