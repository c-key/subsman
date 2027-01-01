<?php
declare(strict_types=1);

use PHPUnit\Framework\TestCase;
use SubsMan\Domain\ValueObject\Day;
use SubsMan\Infrastructure\Persistence\SqliteMigrator;
use SubsMan\Infrastructure\Sqlite;

final class SqliteMigrationTest extends TestCase
{
    public function testFreshUserDatabaseIsMigrated(): void
    {
        $store = new Sqlite(':memory:');
        self::assertSame(9, (int) $store->db->query('PRAGMA user_version')->fetchColumn());
        self::assertSame(['budgets', 'contract_tags', 'contracts', 'deliveries', 'icons', 'labels', 'logos', 'payments', 'preferences', 'profiles', 'templates', 'terms'], $store->db->query("SELECT name FROM sqlite_master WHERE type='table' ORDER BY name")->fetchAll(PDO::FETCH_COLUMN));
    }

    public function testExistingAccountsAndLoginLimitsSurviveUpgradeAndRerun(): void
    {
        $db = new PDO('sqlite::memory:');
        $db->exec("CREATE TABLE accounts (id TEXT PRIMARY KEY, email TEXT NOT NULL UNIQUE, hash TEXT NOT NULL);
            CREATE TABLE login_attempts (ip TEXT PRIMARY KEY, expires INTEGER NOT NULL, attempts INTEGER NOT NULL);
            INSERT INTO accounts VALUES ('existing', 'test@example.org', 'test-hash');
            INSERT INTO login_attempts VALUES ('127.0.0.1', 42, 3);");
        $migrator = new SqliteMigrator(__DIR__ . '/../sql/migrations/accounts');
        $migrator->migrate($db);
        $migrator->migrate($db);
        self::assertSame(8, (int) $db->query('PRAGMA user_version')->fetchColumn());
        self::assertSame('test@example.org', $db->query('SELECT email FROM accounts')->fetchColumn());
        self::assertSame(3, (int) $db->query('SELECT attempts FROM login_attempts')->fetchColumn());
        self::assertSame('login_attempts_expiry', $db->query("SELECT name FROM sqlite_master WHERE name='login_attempts_expiry'")->fetchColumn());
    }

    public function testOnlyASingleExistingAccountBecomesAdmin(): void
    {
        foreach ([1 => ['admin'], 2 => ['editor', 'editor']] as $count => $roles) {
            $db = new PDO('sqlite::memory:');
            foreach (['001-accounts', '002-login-attempts', '003-username', '004-calendar'] as $step) {
                $db->exec((string)file_get_contents(__DIR__ . "/../sql/migrations/accounts/$step.sql"));
            }
            for ($i = 0; $i < $count; ++$i) { $db->exec("INSERT INTO accounts (id, email, hash) VALUES ('$i', '$i@example.org', 'x')"); }
            $db->exec('PRAGMA user_version=4');
            (new SqliteMigrator(__DIR__ . '/../sql/migrations/accounts'))->migrate($db);
            self::assertSame($roles, $db->query('SELECT role FROM accounts')->fetchAll(PDO::FETCH_COLUMN));
        }
    }

    public function testVersionOneContractsKeepTheirDataWithoutBacklogOfOpenPayments(): void
    {
        $file = tempnam(sys_get_temp_dir(), 'subsman-');
        self::assertNotFalse($file);
        $id = str_repeat('a', 32);
        try {
            $db = new PDO('sqlite:' . $file);
            $db->exec((string)file_get_contents(__DIR__ . '/../sql/migrations/user/001-contracts.sql'));
            $db->exec("INSERT INTO contracts VALUES ('$id', 'Mobil', '2024-01-01', '2024-01-31', 3, '2025-01-01', '2024-12-01', NULL, 7, 4);
                INSERT INTO terms VALUES ('$id', '2024-01-01', 999, 'EUR', 'Basic', 'Alt', NULL);
                INSERT INTO deliveries VALUES ('old-reminder', '2024-01-01');
                PRAGMA user_version=1;");
            unset($db);
            $store = new Sqlite($file);
            $contract = $store->contracts->get($id);
            self::assertNotNull($contract);
            self::assertSame(4, $contract->revision);
            self::assertSame('Mobil', $contract->details->name);
            self::assertSame('2024-04-30', $contract->nextPayment(new Day('2024-02-01'))?->value);
            self::assertSame('2024-12-01', $contract->nextDeadline(new Day('2024-11-01'))?->value);
            self::assertSame(999, $contract->periodOn(new Day('2024-02-01'))?->terms->price->minor);
            self::assertCount(0, array_filter($store->views->overview(new Day('2024-06-01'))[0]['open']));
            self::assertSame('old-reminder', $store->db->query('SELECT event_key FROM deliveries')->fetchColumn());
            unset($store);
        } finally { unlink($file); }
    }

    public function testUsedEntriesAreListedAfterTheUpgrade(): void
    {
        $db = new PDO('sqlite::memory:');
        foreach (['001-contracts', '002-v1-planning', '003-profiles', '004-icons'] as $step) {
            $db->exec((string)file_get_contents(__DIR__ . "/../sql/migrations/user/$step.sql"));
        }
        $db->exec("INSERT INTO contracts (id, name, start, lead_days, revision, category) VALUES ('a', 'A', '2026-01-01', 7, 1, 'Medien'), ('b', 'B', '2026-01-01', 7, 1, 'Medien');
            INSERT INTO terms (contract_id, starts, minor, currency, tier, description, provider) VALUES ('a', '2026-01-01', 1, 'EUR', '', '', 'Netz');
            PRAGMA user_version=4;");
        (new SqliteMigrator(__DIR__ . '/../sql/migrations/user'))->migrate($db);
        self::assertSame(['category' => 'Medien', 'provider' => 'Netz'], $db->query('SELECT kind, name FROM labels ORDER BY kind')->fetchAll(PDO::FETCH_KEY_PAIR));
    }

    public function testLeadTimeBecomesAListAndSentRemindersStaySent(): void
    {
        $db = new PDO('sqlite::memory:');
        foreach (glob(__DIR__ . '/../sql/migrations/user/00[1-8]-*.sql') ?: [] as $step) { $db->exec((string)file_get_contents($step)); }
        $id = str_repeat('a', 32);
        $db->exec("INSERT INTO contracts (id, name, start, lead_days, revision) VALUES ('$id', 'A', '2026-01-01', 7, 1);
            INSERT INTO deliveries VALUES ('$id:Zahlung:2026-02-01:', '2026-01-25'), ('gone:Zahlung:2026-02-01:', '2026-01-25');
            INSERT INTO templates VALUES ('T', '{\"leadDays\":30,\"tier\":\"Ä\"}');
            PRAGMA user_version=8;");
        (new SqliteMigrator(__DIR__ . '/../sql/migrations/user'))->migrate($db);
        self::assertSame('7', $db->query('SELECT remind_before FROM contracts')->fetchColumn());
        self::assertSame(["$id:Zahlung:2026-02-01:" => 7, 'gone:Zahlung:2026-02-01:' => 0], $db->query('SELECT event_key, lead_days FROM deliveries ORDER BY event_key')->fetchAll(PDO::FETCH_KEY_PAIR));
        self::assertSame(['leadDays' => [30], 'tier' => 'Ä'], json_decode((string)$db->query('SELECT fields FROM templates')->fetchColumn(), true));
    }

    public function testMigrationFailureRollsBackSchemaAndVersion(): void
    {
        $db = new PDO('sqlite::memory:');
        $dir = sys_get_temp_dir() . '/subsman-migrations-' . bin2hex(random_bytes(8));
        self::assertTrue(mkdir($dir, 0700));
        $first = $dir . '/001-first.sql';
        $second = $dir . '/002-invalid.sql';
        try {
            file_put_contents($first, 'CREATE TABLE first (id INTEGER);');
            file_put_contents($second, 'CREATE TABLE second (id INTEGER); INVALID SQL;');
            try {
                (new SqliteMigrator($dir))->migrate($db);
                self::fail('Migration hätte fehlschlagen müssen.');
            } catch (PDOException) {
                self::assertSame(0, (int) $db->query('PRAGMA user_version')->fetchColumn());
                self::assertSame([], $db->query("SELECT name FROM sqlite_master WHERE type='table'")->fetchAll(PDO::FETCH_COLUMN));
            }
        } finally {
            unlink($second);
            unlink($first);
            rmdir($dir);
        }
    }

    public function testNewerSchemaIsRejectedWithoutDowngrading(): void
    {
        $db = new PDO('sqlite::memory:');
        $db->exec('PRAGMA user_version=99');
        $this->expectException(RuntimeException::class);
        try {
            (new SqliteMigrator(__DIR__ . '/../sql/migrations/user'))->migrate($db);
        } finally {
            self::assertSame(99, (int) $db->query('PRAGMA user_version')->fetchColumn());
        }
    }
}
