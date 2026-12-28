<?php
declare(strict_types=1);
namespace SubsMan\Infrastructure\Persistence;

use PDO;

/** Runs ordered, forward-only SQL migrations for one SQLite database. */
final readonly class SqliteMigrator
{
    public function __construct(private string $directory) {}

    public function migrate(PDO $db): void
    {
        $files = $this->files();
        $target = count($files);
        if ($this->version($db) === $target) { return; }

        // Lock before re-reading the version: Web and Cron may start at the same time.
        $db->exec('BEGIN IMMEDIATE');
        try {
            $current = $this->version($db);
            if ($current < 0 || $current > $target) {
                throw new \RuntimeException('SQLite-Schemaversion wird von diesem Programmstand nicht unterstützt.');
            }
            for ($i = $current; $i < $target; ++$i) {
                $sql = file_get_contents($files[$i]);
                if ($sql === false || trim($sql) === '') { throw new \RuntimeException('SQLite-Migration fehlt oder ist leer.'); }
                $db->exec($sql);
                $db->exec('PRAGMA user_version = ' . ($i + 1));
            }
            $db->exec('COMMIT');
        } catch (\Throwable $e) {
            $db->exec('ROLLBACK');
            throw $e;
        }
    }

    /** @return list<string> */
    private function files(): array
    {
        $files = glob($this->directory . '/*.sql');
        if (!$files) { throw new \RuntimeException('Keine SQLite-Migrationen gefunden.'); }
        sort($files, SORT_STRING);
        foreach ($files as $index => $file) {
            if (!str_starts_with(basename($file), sprintf('%03d-', $index + 1))) {
                throw new \RuntimeException('SQLite-Migrationen müssen lückenlos und eindeutig nummeriert sein.');
            }
        }
        return $files;
    }

    private function version(PDO $db): int
    {
        return (int)($db->query('PRAGMA user_version') ?: throw new \RuntimeException('Schemaversion nicht lesbar.'))->fetchColumn();
    }
}
