<?php
declare(strict_types=1);

use PHPUnit\Framework\TestCase;
use Vertragsplaner\Infrastructure\Persistence\SqliteMigrator;
use Vertragsplaner\Infrastructure\Sqlite;

final class SqliteMigrationTest extends TestCase
{
    public function testFreshUserDatabaseIsMigrated(): void
    {
        $store = new Sqlite(':memory:');
        self::assertSame(1, (int) $store->db->query('PRAGMA user_version')->fetchColumn());
        self::assertSame(['contracts', 'deliveries', 'terms'], $store->db->query("SELECT name FROM sqlite_master WHERE type='table' ORDER BY name")->fetchAll(PDO::FETCH_COLUMN));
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
        self::assertSame(2, (int) $db->query('PRAGMA user_version')->fetchColumn());
        self::assertSame('test@example.org', $db->query('SELECT email FROM accounts')->fetchColumn());
        self::assertSame(3, (int) $db->query('SELECT attempts FROM login_attempts')->fetchColumn());
        self::assertSame('login_attempts_expiry', $db->query("SELECT name FROM sqlite_master WHERE name='login_attempts_expiry'")->fetchColumn());
    }

    public function testExistingVersionOneUserDatabaseKeepsItsData(): void
    {
        $db = new PDO('sqlite::memory:');
        $db->exec("CREATE TABLE deliveries (event_key TEXT PRIMARY KEY, sent_at TEXT NOT NULL);
            INSERT INTO deliveries VALUES ('old-reminder', '2024-01-01');
            PRAGMA user_version=1;");
        (new SqliteMigrator(__DIR__ . '/../sql/migrations/user'))->migrate($db);
        self::assertSame(1, (int) $db->query('PRAGMA user_version')->fetchColumn());
        self::assertSame('old-reminder', $db->query('SELECT event_key FROM deliveries')->fetchColumn());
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
