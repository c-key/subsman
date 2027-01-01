<?php
declare(strict_types=1);
namespace SubsMan\Presentation\Http;

use SubsMan\Application\Port\UserRepository;

final readonly class Session
{
    private const int IDLE_SECONDS = 12 * 3600;
    /** Compared for unknown accounts, so both cases take the same time. */
    private const string UNKNOWN_HASH = '$2y$12$4P4RKgBK.MRhOdWrslxq4.cl8mz1EAq/fhkgzPq8b5AKbUrVzjd0G';

    public function __construct(private UserRepository $users, private bool $allowLocalHttp) {}

    /** @param array<array-key, mixed> $server */
    public function start(array $server): void
    {
        $secure = $this->requireHttps($server);
        ini_set('session.use_strict_mode', '1');
        ini_set('session.use_only_cookies', '1');
        ini_set('session.gc_maxlifetime', (string)self::IDLE_SECONDS);
        session_name('vertragsplaner');
        session_set_cookie_params([
            'secure' => $secure, 'httponly' => true, 'samesite' => 'Strict',
            'path' => rtrim(str_replace('\\', '/', dirname((string)$server['SCRIPT_NAME'])), '/') . '/',
        ]);
        if (!session_start()) { throw new \RuntimeException('Session nicht verfügbar.'); }
    }

    /**
     * @param array<array-key, mixed> $server
     * @return bool false for permitted local HTTP
     */
    public function requireHttps(array $server): bool
    {
        $secure = !in_array($server['HTTPS'] ?? '', ['', 'off', '0'], true);
        if (!$secure && !$this->allowLocalHttp) { throw new HttpError(400, 'request.https'); }
        return $secure;
    }

    /** @param array<array-key, mixed> $data */
    public function login(array $data, string $address): void
    {
        [$login, $password] = self::credentials($data);
        $this->limitAttempts($address);
        $user = $this->users->findLogin($login);
        $valid = password_verify($password, $user->hash ?? self::UNKNOWN_HASH);
        if (!$valid || !$user) { throw new HttpError(401, 'auth.invalid'); }
        // Only after the password, so nobody else learns about the block.
        if ($user->blocked) { throw new HttpError(403, 'auth.blocked'); }
        if (password_needs_rehash($user->hash, PASSWORD_DEFAULT)) {
            $this->users->changeHash($user->id, password_hash($password, PASSWORD_DEFAULT));
        }
        $this->renew($user->id);
    }

    public function limitAttempts(string $address): void
    {
        if (!$this->users->reserveAttempt($address, time())) { throw new HttpError(429, 'auth.limit'); }
    }

    /** Binds the session to the current password. Sessions started with an earlier one end. */
    public function renew(string $id): void
    {
        if (!session_regenerate_id(true)) { throw new \RuntimeException('Session-ID nicht erneuert.'); }
        $_SESSION = ['id' => $id, 'seen' => time(), 'key' => $this->key($id)];
    }

    private function key(string $id): string
    {
        $user = $this->users->credentials($id) ?? throw new HttpError(401, 'auth.required');
        return hash('sha256', $user->hash);
    }

    public function accountId(): string
    {
        $id = $_SESSION['id'] ?? null;
        $expired = time() - (int)($_SESSION['seen'] ?? 0) > self::IDLE_SECONDS;
        if (!is_string($id) || $expired || !hash_equals($this->key($id), (string)($_SESSION['key'] ?? ''))) {
            $_SESSION = [];
            throw new HttpError(401, 'auth.required');
        }
        $_SESSION['seen'] = time();
        return $id;
    }

    public function logout(): void
    {
        $_SESSION = [];
        if (!session_destroy()) { throw new \RuntimeException('Session nicht beendet.'); }
    }

    /**
     * @param array<array-key, mixed> $data
     * @return array{string, string}
     */
    private static function credentials(array $data): array
    {
        $login = $data['login'] ?? null;
        $password = $data['password'] ?? null;
        // bcrypt ignores everything after 72 bytes and stops at a null byte.
        if (!is_string($login) || strlen($login) > 254 || !is_string($password) || strlen($password) > 72 || str_contains($password, "\0")) {
            throw new HttpError(401, 'auth.invalid');
        }
        return [$login, $password];
    }
}
