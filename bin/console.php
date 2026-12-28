<?php
declare(strict_types=1);
use SubsMan\Application\UseCase\SendReminders;
use SubsMan\Infrastructure\Installation;
use SubsMan\Infrastructure\Mail\ReminderSenderFactory;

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
    $app->accounts->add(new \SubsMan\Application\Dto\Account($id, $email), password_hash($password, PASSWORD_DEFAULT));
    echo "Konto angelegt.\n";
    exit;
}
if ($command === 'migrate') {
    $accounts = $app->accounts->all();
    foreach ($accounts as $account) { $app->store($account->id); }
    echo "Kontendatenbank und " . count($accounts) . " Nutzer-Datenbanken auf aktuellem Stand.\n";
    exit;
}
if ($command !== 'notify') { fwrite(STDERR, "Befehle: add-user EMAIL | migrate | notify\n"); exit(1); }
$lock = fopen($app->data . '/notify.lock', 'c');
if (!$lock) { throw new RuntimeException('Cron-Sperre kann nicht geöffnet werden.'); }
if (!flock($lock, LOCK_EX | LOCK_NB)) { exit; }
$today = $app->today();
$sender = ReminderSenderFactory::create($app->config, $app->data);
$failed = false;
foreach ($app->accounts->all() as $user) {
    try {
        (new SendReminders($app->store($user->id)->reminders, $sender))->run($user->email, $today);
    } catch (Throwable $e) { $failed = true; fwrite(STDERR, 'Erinnerungsfehler für Konto ' . $user->id . ' (' . $e::class . ").\n"); }
}
exit($failed ? 1 : 0);
