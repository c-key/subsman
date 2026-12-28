<?php
declare(strict_types=1);
namespace SubsMan\Presentation\Http;

use SubsMan\Application\Port\UserRepository;

final readonly class Session
{
    private const int IDLE_SECONDS = 12 * 3600;
    /** Compared for unknown addresses, so both cases take the same time. */
    private const string UNKNOWN_HASH = '$2y$12$4P4RKgBK.MRhOdWrslxq4.cl8mz1EAq/fhkgzPq8b5AKbUrVzjd0G';

    public function __construct(private UserRepository $users, private bool $allowLocalHttp) {}

    /** @param array<array-key, mixed> $server */
    public function start(array $server): void
    {
        $secure = !in_array($server['HTTPS'] ?? '', ['', 'off', '0'], true);
        if (!$secure && !$this->allowLocalHttp) { throw new HttpError(400, 'request.https'); }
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

    /** @param array<array-key, mixed> $data */
    public function login(array $data, string $address): void
    {
        [$email, $password] = self::credentials($data);
        if (!$this->users->reserveAttempt($address, time())) { throw new HttpError(429, 'auth.limit'); }
        $user = $this->users->findLogin($email);
        $valid = password_verify($password, $user->hash ?? self::UNKNOWN_HASH);
        if (!$valid || !$user) { throw new HttpError(401, 'auth.invalid'); }
        if (password_needs_rehash($user->hash, PASSWORD_DEFAULT)) {
            $this->users->changeHash($user->id, password_hash($password, PASSWORD_DEFAULT));
        }
        if (!session_regenerate_id(true)) { throw new \RuntimeException('Session-ID nicht erneuert.'); }
        $_SESSION = ['id' => $user->id, 'seen' => time()];
    }

    public function accountId(): string
    {
        $id = $_SESSION['id'] ?? null;
        if (!is_string($id) || time() - (int)($_SESSION['seen'] ?? 0) > self::IDLE_SECONDS) {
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
        $email = $data['email'] ?? null;
        $password = $data['password'] ?? null;
        // bcrypt ignores everything after 72 bytes and stops at a null byte.
        if (!is_string($email) || strlen($email) > 254 || !is_string($password) || strlen($password) > 72 || str_contains($password, "\0")) {
            throw new HttpError(401, 'auth.invalid');
        }
        return [$email, $password];
    }
}
