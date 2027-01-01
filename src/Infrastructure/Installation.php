<?php
declare(strict_types=1);
namespace SubsMan\Infrastructure;

use SubsMan\Application\Access\{LinkMailer, LinkService};
use SubsMan\Application\Calendar\CalendarAccess;
use SubsMan\Application\Port\{ChannelSender, LinkRepository, MailSender, RateRepository, ReminderRunLog, ShareRepository, UserRepository};
use SubsMan\Domain\ValueObject\Day;
use SubsMan\Infrastructure\Channel\{FileChannelSender, HttpChannelSender};
use SubsMan\Infrastructure\Mail\MailSenderFactory;
use SubsMan\Infrastructure\Persistence\{ConnectionFactory, SqlStatements, SqliteCalendarKeyRepository, SqliteLinkRepository, SqliteRateRepository, SqliteReminderRunLog, SqliteShareRepository, SqliteUserRepository};

final class Installation
{
    public readonly string $data;
    public readonly \DateTimeZone $zone;
    public readonly UserRepository $accounts;
    public readonly CalendarAccess $calendars;
    public readonly ShareRepository $shares;
    public readonly LinkRepository $links;
    public readonly LinkService $linkService;
    public readonly RateRepository $rates;
    public readonly ReminderRunLog $reminderRuns;
    /** @var array<string, mixed> */
    public readonly array $config;
    private readonly \PDO $db;

    public function __construct()
    {
        umask(0077);
        $this->config = self::config();
        $this->zone = new \DateTimeZone($this->config['timezone'] ?? 'Europe/Berlin');
        $this->data = self::dataDirectory((string)($this->config['data'] ?? ''));
        $this->db = ConnectionFactory::accounts($this->data . '/accounts.sqlite');
        $this->accounts = new SqliteUserRepository($this->db);
        $sql = new SqlStatements($this->db);
        $this->calendars = new CalendarAccess(new SqliteCalendarKeyRepository($sql));
        $this->shares = new SqliteShareRepository($sql);
        $this->rates = new SqliteRateRepository($sql);
        $this->reminderRuns = new SqliteReminderRunLog($sql);
        $this->links = new SqliteLinkRepository($sql);
        $this->linkService = new LinkService($this->links, $this->accounts, $this->shares);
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
    public function mail(): MailSender { return MailSenderFactory::create($this->config, $this->data); }
    public function channels(): ChannelSender
    {
        // Development installations keep all messages on the machine.
        return ($this->config['mail_transport'] ?? '') === 'file' ? new FileChannelSender($this->mail()) : new HttpChannelSender();
    }
    public function linkMailer(): LinkMailer
    {
        $address = (string)($this->config['url'] ?? '');
        return new LinkMailer($this->linkService, $this->links, $address === '' ? null : $this->mail(), $address);
    }
    public function store(string $id): Sqlite { return new Sqlite($this->file($id)); }

    /**
     * Removes an account with its contracts. The account stays when its file cannot be deleted, so the call can be repeated.
     * @return bool false for the last active admin, who stays
     */
    public function removeAccount(string $id): bool
    {
        $file = $this->file($id);
        $this->db->beginTransaction();
        try {
            $removed = $this->accounts->remove($id);
            if ($removed) { self::erase($file); }
            $this->db->commit();
            return $removed;
        } catch (\Throwable $cause) {
            $this->db->rollBack();
            throw $cause;
        }
    }

    private static function erase(string $database): void
    {
        foreach (['', '-journal', '-wal', '-shm'] as $suffix) {
            if (file_exists($database . $suffix) && !@unlink($database . $suffix)) { throw new \RuntimeException('Nutzer-Datenbank nicht gelöscht.'); }
        }
    }

    private function file(string $id): string
    {
        if (!preg_match('/\A[a-f0-9]{32}\z/', $id)) { throw new \InvalidArgumentException('Ungültige Konto-ID.'); }
        return $this->data . '/user-' . $id . '.sqlite';
    }
}
