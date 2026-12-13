<?php
declare(strict_types=1);
namespace SubsMan\Presentation\Http;

use SubsMan\Infrastructure\Installation;

final readonly class Session
{
    public function __construct(private Installation $app) {}

    public function start(): void
    {
        $secure = !in_array($_SERVER['HTTPS'] ?? '', ['', 'off', '0'], true);
        if (!$secure && !($this->app->config['allow_http_local'] ?? false)) { throw new HttpError(400, 'request.https'); }
        ini_set('session.use_strict_mode', '1');
        ini_set('session.use_only_cookies', '1');
        session_name('vertragsplaner');
        session_set_cookie_params(['secure'=>$secure, 'httponly'=>true, 'samesite'=>'Strict', 'path'=>rtrim(dirname($_SERVER['SCRIPT_NAME']), '/') . '/']);
        if (!session_start()) { throw new \RuntimeException('Session nicht verfügbar.'); }
    }

    public function login(array $data, string $address): void
    {
        $email = $data['email'] ?? null;
        $password = $data['password'] ?? null;
        if (!is_string($email) || strlen($email)>254 || !is_string($password) || strlen($password)>72 || str_contains($password, "\0")) {
            throw new HttpError(401, 'auth.invalid');
        }
        $now = time();
        $db = $this->app->accounts;
        $db->prepare('DELETE FROM login_attempts WHERE expires<=?')->execute([$now]);
        $limit = $db->prepare('INSERT INTO login_attempts (ip,expires,attempts) VALUES (?,?,1) ON CONFLICT(ip) DO UPDATE SET attempts=attempts+1 WHERE attempts<12 RETURNING attempts');
        $limit->execute([$address, $now+600]);
        $attempt = $limit->fetchColumn();
        $limit->closeCursor();
        if ($attempt === false) { throw new HttpError(429, 'auth.limit'); }
        $query = $db->prepare('SELECT id,hash FROM accounts WHERE email=?');
        $query->execute([strtolower(trim($email))]);
        $user = $query->fetch();
        $valid = password_verify($password, $user['hash'] ?? '$2y$12$4P4RKgBK.MRhOdWrslxq4.cl8mz1EAq/fhkgzPq8b5AKbUrVzjd0G');
        if (!$valid || !$user) { throw new HttpError(401, 'auth.invalid'); }
        if (!session_regenerate_id(true)) { throw new \RuntimeException('Session-ID nicht erneuert.'); }
        $_SESSION = ['id'=>$user['id']];
    }

    public function accountId(): string
    {
        return $_SESSION['id'] ?? throw new HttpError(401, 'auth.required');
    }

    public function logout(): void
    {
        $_SESSION = [];
        if (!session_destroy()) { throw new \RuntimeException('Session nicht beendet.'); }
    }
}
