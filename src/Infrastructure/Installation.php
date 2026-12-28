<?php
declare(strict_types=1);
namespace SubsMan\Infrastructure;

use SubsMan\Application\Calendar\CalendarAccess;
use SubsMan\Application\Port\UserRepository;
use SubsMan\Domain\ValueObject\Day;
use SubsMan\Infrastructure\Persistence\{ConnectionFactory, SqlStatements, SqliteCalendarKeyRepository, SqliteUserRepository};

final class Installation
{
    public readonly string $data;
    public readonly \DateTimeZone $zone;
    public readonly UserRepository $accounts;
    public readonly CalendarAccess $calendars;
    /** @var array<string, mixed> */
    public readonly array $config;

    public function __construct()
    {
        umask(0077);
        $this->config = self::config();
        $this->zone = new \DateTimeZone($this->config['timezone'] ?? 'Europe/Berlin');
        $this->data = self::dataDirectory((string)($this->config['data'] ?? ''));
        $db = ConnectionFactory::accounts($this->data . '/accounts.sqlite');
        $this->accounts = new SqliteUserRepository($db);
        $this->calendars = new CalendarAccess(new SqliteCalendarKeyRepository(new SqlStatements($db)));
    }

    /**
     * @return array<string, mixed>
     * @psalm-suppress TaintedInclude The path comes from the operator's environment, requests cannot set it.
     */
    private static function config(): array
    {
        $file = getenv('SUBSMAN_CONFIG') ?: dirname(__DIR__, 2) . '/config.local.php';
        return is_file($file) ? require $file : throw new \RuntimeException('Konfiguration fehlt.');
    }

    private static function dataDirectory(string $path): string
    {
        if ($path === '' || !is_dir($path) || !is_writable($path)) { throw new \RuntimeException('Datenverzeichnis fehlt oder ist nicht beschreibbar.'); }
        $data = realpath($path) ?: throw new \RuntimeException('Datenpfad ungültig.');
        $root = PHP_SAPI === 'cli' ? false : realpath($_SERVER['DOCUMENT_ROOT'] ?? '');
        if ($root && ($data === $root || str_starts_with($data, rtrim($root, '/\\') . DIRECTORY_SEPARATOR))) {
            throw new \RuntimeException('Datenverzeichnis liegt im Webroot.');
        }
        return $data;
    }

    public function today(): Day { return new Day((new \DateTimeImmutable('now', $this->zone))->format('Y-m-d')); }
    /** For the sign-in page and accounts without a choice of their own. */
    public function design(): string { return (string)($this->config['design'] ?? 'standard'); }
    public function store(string $id): Sqlite
    {
        if (!preg_match('/\A[a-f0-9]{32}\z/', $id)) { throw new \InvalidArgumentException('Ungültige Konto-ID.'); }
        return new Sqlite($this->data . '/user-' . $id . '.sqlite');
    }
}
