<?php
declare(strict_types=1);

use Vertragsplaner\Application\{Conflict, NotFound, SaveContract};
use Vertragsplaner\Infrastructure\Installation;

ini_set('display_errors', '0');
header('Cache-Control: no-store');
header('X-Content-Type-Options: nosniff');
header('Content-Type: application/json; charset=utf-8');
function respond(mixed $value, int $status = 200): never {
    http_response_code($status);
    echo json_encode($value, JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE);
    exit;
}
try {
    require dirname(__DIR__) . '/vendor/autoload.php';
    $app = new Installation();
    $secure = !in_array($_SERVER['HTTPS'] ?? '', ['', 'off', '0'], true);
    if (!$secure && !($app->config['allow_http_local'] ?? false)) { respond(['error'=>'HTTPS erforderlich.'], 400); }
    ini_set('session.use_strict_mode', '1');
    ini_set('session.use_only_cookies', '1');
    session_name('vertragsplaner');
    session_set_cookie_params(['secure'=>$secure, 'httponly'=>true, 'samesite'=>'Strict', 'path'=>rtrim(dirname($_SERVER['SCRIPT_NAME']), '/') . '/']);
    if (!session_start()) { throw new RuntimeException('Session nicht verfügbar.'); }
    $method = $_SERVER['REQUEST_METHOD'];
    $route = $_GET['route'] ?? '';
    if (!is_string($route)) { respond(['error'=>'Ungültige Route.'], 400); }
    $data = [];
    if ($method !== 'GET') {
        if (($_SERVER['HTTP_X_VERTRAGSPLANER'] ?? '') !== '1' || strtolower(trim(explode(';', $_SERVER['CONTENT_TYPE'] ?? '')[0])) !== 'application/json') {
            respond(['error'=>'Nur JSON-Anfragen mit Anwendungsheader.'], 415);
        }
        $raw = file_get_contents('php://input', false, null, 0, 32769);
        if ($raw === false || strlen($raw) > 32768) { respond(['error'=>'Anfrage zu groß.'], 413); }
        $data = json_decode($raw, true, 16, JSON_THROW_ON_ERROR);
        if (!is_array($data)) { respond(['error'=>'Ungültiges JSON.'], 400); }
    }
    if ($method === 'POST' && $route === 'login') {
        $email = $data['email'] ?? null;
        $password = $data['password'] ?? null;
        if (!is_string($email) || strlen($email)>254 || !is_string($password) || strlen($password)>256 || str_contains($password, "\0")) { respond(['error'=>'Anmeldung fehlgeschlagen.'], 401); }
        $now = time();
        $app->accounts->exec('CREATE TABLE IF NOT EXISTS login_attempts (ip TEXT PRIMARY KEY, expires INTEGER NOT NULL, attempts INTEGER NOT NULL); CREATE INDEX IF NOT EXISTS login_attempts_expiry ON login_attempts(expires)');
        $clean = $app->accounts->prepare('DELETE FROM login_attempts WHERE expires<=?');
        $clean->execute([$now]);
        $limit = $app->accounts->prepare('INSERT INTO login_attempts (ip,expires,attempts) VALUES (?,?,1) ON CONFLICT(ip) DO UPDATE SET attempts=attempts+1 WHERE attempts<12 RETURNING attempts');
        $limit->execute([$_SERVER['REMOTE_ADDR'] ?? '', $now+600]);
        $attempt = $limit->fetchColumn();
        $limit->closeCursor();
        if ($attempt === false) { respond(['error'=>'Zu viele Anmeldeversuche. Bitte später erneut versuchen.'], 429); }
        $q = $app->accounts->prepare('SELECT * FROM accounts WHERE email=?');
        $q->execute([strtolower(trim($email))]);
        $user = $q->fetch();
        $valid = password_verify($password, $user['hash'] ?? '$2y$12$4P4RKgBK.MRhOdWrslxq4.cl8mz1EAq/fhkgzPq8b5AKbUrVzjd0G');
        if (!$valid || !$user) { respond(['error'=>'Anmeldung fehlgeschlagen.'], 401); }
        session_regenerate_id(true);
        $_SESSION = ['id'=>$user['id']];
        respond(['ok'=>true]);
    }
    if (!isset($_SESSION['id'])) { respond(['error'=>'Bitte anmelden.'], 401); }
    if ($method === 'POST' && $route === 'logout') {
        $_SESSION = [];
        session_destroy();
        respond(['ok'=>true]);
    }
    $id = $_SESSION['id'];
    session_write_close();
    $db = $app->store($id);
    $today = $app->today();
    if ($method === 'GET' && $route === 'export') {
        $tmp = tempnam($app->data, 'snapshot-');
        if ($tmp === false) { throw new RuntimeException('Exportdatei nicht verfügbar.'); }
        try {
            $db->query('VACUUM INTO ?', [$tmp]);
            header('Content-Type: application/vnd.sqlite3');
            header('Content-Disposition: attachment; filename="vertraege.sqlite"');
            readfile($tmp);
        } finally { unlink($tmp); }
        exit;
    }
    if ($method === 'GET' && $route === 'contracts') {
        respond(['today'=>$today->value, 'contracts'=>$db->overview($today), 'upcoming'=>$db->agenda($today)]);
    }
    $save = new SaveContract($db);
    if ($method === 'POST' && $route === 'contracts') { respond(['id'=>$save->create($data)], 201); }
    if (preg_match('~\Acontracts/([a-f0-9]{32})(/terms)?\z~', $route, $match)) {
        $contractId = $match[1];
        if (!empty($match[2]) && $method === 'DELETE') {
            $save->withdrawTerms($contractId, $data, $today);
            respond(['ok'=>true]);
        }
        if (!empty($match[2]) && in_array($method, ['POST','PUT'], true)) {
            $save->changeTerms($contractId, $data, $method === 'PUT');
            respond(['ok'=>true]);
        }
        if (empty($match[2]) && $method === 'PUT') { $save->update($contractId, $data); respond(['ok'=>true]); }
        if (empty($match[2]) && $method === 'GET') {
            $c = $db->get($contractId) ?? throw new NotFound('Vertrag nicht gefunden.');
            respond(['id'=>$c->id,'name'=>$c->name,'start'=>$c->start->value,'payment'=>$c->payment?->value,'paymentMonths'=>$c->paymentMonths,'renewal'=>$c->renewal?->value,'cancelBy'=>$c->cancelBy?->value,'ends'=>$c->ends?->value,'leadDays'=>$c->leadDays,'revision'=>$c->revision,'nextPayment'=>$c->nextPayment($today)?->value,
                'terms'=>array_map(static fn ($t)=>['from'=>$t->from->value,'minor'=>$t->price->minor,'currency'=>$t->price->currency,'tier'=>$t->tier,'description'=>$t->description,'decision'=>$t->decision?->value], $c->conditions())]);
        }
    }
    respond(['error'=>'Route nicht gefunden.'], 404);
} catch (NotFound $e) { respond(['error'=>$e->getMessage()], 404); }
catch (Conflict|DomainException $e) { respond(['error'=>$e->getMessage()], 409); }
catch (InvalidArgumentException|JsonException $e) { respond(['error'=>$e->getMessage()], 422); }
catch (Throwable $e) { error_log((string)$e); respond(['error'=>'Interner Fehler.'], 500); }
