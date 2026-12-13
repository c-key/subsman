<?php
declare(strict_types=1);
namespace SubsMan\Infrastructure\Persistence;

use PDO;
use SubsMan\Application\Dto\{Account, LoginRecord};
use SubsMan\Application\Port\UserRepository;

final readonly class SqliteUserRepository implements UserRepository
{
    public function __construct(private PDO $db) {}

    public function add(Account $account, string $hash): void
    {
        $this->execute('insert', [$account->id, strtolower(trim($account->email)), $hash]);
    }

    public function all(): array
    {
        $accounts = [];
        foreach ($this->execute('list') as $row) {
            $accounts[] = new Account($row['id'], $row['email']);
        }
        return $accounts;
    }

    public function findLogin(string $email): ?LoginRecord
    {
        $row = $this->execute('login', [strtolower(trim($email))])->fetch();
        return $row ? new LoginRecord($row['id'], $row['hash']) : null;
    }

    public function reserveAttempt(string $address, int $now): bool
    {
        $this->execute('expire', [$now]);
        $query = $this->execute('reserve', [$address, $now + 600]);
        try { return $query->fetchColumn() !== false; }
        finally { $query->closeCursor(); }
    }

    private function execute(string $name, array $params = []): \PDOStatement
    {
        $sql = file_get_contents(dirname(__DIR__, 3) . '/sql/accounts/' . $name . '.sql');
        if ($sql === false) { throw new \RuntimeException('Kontenabfrage fehlt.'); }
        $statement = $this->db->prepare($sql);
        $statement->execute($params);
        return $statement;
    }
}
