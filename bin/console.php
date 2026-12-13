<?php
declare(strict_types=1);
use Vertragsplaner\Application\UseCase\SendReminders;
use Vertragsplaner\Infrastructure\{Installation, SmtpReminderSender};

if (PHP_SAPI !== 'cli') { exit(1); }
require dirname(__DIR__) . '/vendor/autoload.php';
$app = new Installation();
$command = $argv[1] ?? '';
if ($command === 'add-user') {
    $email = strtolower(trim($argv[2] ?? ''));
    if (!filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($email)>254) { fwrite(STDERR, "Gültige E-Mail angeben.\n"); exit(1); }
    fwrite(STDERR, "Passwort über STDIN eingeben (12–72 Bytes; Terminal kann Eingabe anzeigen): ");
    $password = rtrim((string) fgets(STDIN), "\r\n");
    if (strlen($password)<12 || strlen($password)>72 || str_contains($password, "\0")) { fwrite(STDERR, "Ungültiges Passwort.\n"); exit(1); }
    $id = bin2hex(random_bytes(16));
    $q = $app->accounts->prepare('INSERT INTO accounts (id,email,hash) VALUES (?,?,?)');
    $q->execute([$id,$email,password_hash($password,PASSWORD_DEFAULT)]);
    echo "Konto angelegt.\n";
    exit;
}
if ($command === 'migrate') {
    $ids = $app->accounts->query('SELECT id FROM accounts ORDER BY id')->fetchAll(PDO::FETCH_COLUMN);
    foreach ($ids as $id) { $app->store($id); }
    echo "Kontendatenbank und " . count($ids) . " Nutzer-Datenbanken auf aktuellem Stand.\n";
    exit;
}
if ($command !== 'notify') { fwrite(STDERR, "Befehle: add-user EMAIL | migrate | notify\n"); exit(1); }
$lock = fopen($app->data . '/notify.lock', 'c');
if (!$lock) { throw new RuntimeException('Cron-Sperre kann nicht geöffnet werden.'); }
if (!flock($lock, LOCK_EX | LOCK_NB)) { exit; }
$today = $app->today();
$sender = new SmtpReminderSender($app->config['smtp']);
$failed = false;
foreach ($app->accounts->query('SELECT id,email FROM accounts')->fetchAll() as $user) {
    try {
        (new SendReminders($app->store($user['id']), $sender))->run($user['email'], $today);
    } catch (Throwable $e) { $failed = true; fwrite(STDERR, 'Erinnerungsfehler für Konto ' . $user['id'] . ' (' . $e::class . ")).\n" ); }
}
exit($failed ? 1 : 0);
