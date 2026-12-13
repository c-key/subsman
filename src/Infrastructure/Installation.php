<?php
declare(strict_types=1);
namespace Vertragsplaner\Infrastructure;

use PDO;
use Vertragsplaner\Domain\ValueObject\Day;
use Vertragsplaner\Infrastructure\Persistence\SqliteMigrator;

final class Installation
{
    public readonly string $data;
    public readonly \DateTimeZone $zone;
    public readonly PDO $accounts;
    public readonly array $config;

    public function __construct()
    {
        umask(0077);
        $configFile = dirname(__DIR__, 2) . '/config.local.php';
        $this->config = is_file($configFile) ? require $configFile : throw new \RuntimeException('Konfiguration fehlt.');
        $this->zone = new \DateTimeZone($this->config['timezone'] ?? 'Europe/Berlin');
        $path = $this->config['data'] ?? '';
        if (!$path || !is_dir($path) || !is_writable($path)) { throw new \RuntimeException('Datenverzeichnis fehlt oder ist nicht beschreibbar.'); }
        $this->data = realpath($path) ?: throw new \RuntimeException('Datenpfad ungültig.');
        $root = realpath($_SERVER['DOCUMENT_ROOT'] ?? '') ?: null;
        if (PHP_SAPI !== 'cli' && $root && ($this->data === $root || str_starts_with($this->data, rtrim($root, '/') . '/'))) {
            throw new \RuntimeException('Datenverzeichnis liegt im Webroot.');
        }
        $this->accounts = new PDO('sqlite:' . $this->data . '/accounts.sqlite', options: [PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC]);
        $this->accounts->exec('PRAGMA foreign_keys=ON; PRAGMA busy_timeout=5000');
        (new SqliteMigrator(__DIR__ . '/../../sql/migrations/accounts'))->migrate($this->accounts);
    }

    public function today(): Day { return new Day((new \DateTimeImmutable('now', $this->zone))->format('Y-m-d')); }
    public function store(string $id): Sqlite
    {
        if (!preg_match('/\A[a-f0-9]{32}\z/', $id)) { throw new \InvalidArgumentException('Ungültige Konto-ID.'); }
        return new Sqlite($this->data . '/user-' . $id . '.sqlite');
    }
}
