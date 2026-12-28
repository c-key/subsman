<?php
declare(strict_types=1);
use SubsMan\Application\Account\AccountRules;
use SubsMan\Application\Dto\Account;
use SubsMan\Application\Exception\AccountRejected;
use SubsMan\Application\UseCase\SendReminders;
use SubsMan\Infrastructure\Installation;
use SubsMan\Infrastructure\Mail\ReminderSenderFactory;

if (PHP_SAPI !== 'cli') { exit(1); }
require dirname(__DIR__) . '/vendor/autoload.php';
$app = new Installation();
$command = $argv[1] ?? '';
if ($command === 'add-user' || $command === 'set-username') {
    try {
        $email = AccountRules::email($argv[2] ?? '');
        $username = AccountRules::username($argv[3] ?? '');
        if ($command === 'set-username') {
            $known = array_find($app->accounts->all(), static fn(Account $a): bool => $a->email === $email);
            if (!$known) { fwrite(STDERR, "Kein Konto mit dieser E-Mail.\n"); exit(1); }
            $app->accounts->update(new Account($known->id, $email, $username));
            echo "Benutzername gespeichert.\n";
            exit;
        }
        fwrite(STDERR, "Passwort über STDIN eingeben (12–72 Bytes; Terminal kann Eingabe anzeigen): ");
        $hash = AccountRules::hash(rtrim((string) fgets(STDIN), "\r\n"));
        $app->accounts->add(new Account(bin2hex(random_bytes(16)), $email, $username), $hash);
    } catch (AccountRejected $rejected) {
        fwrite(STDERR, match ([$rejected->reason, $rejected->field]) {
            ['taken', 'email'] => "E-Mail ist bereits vergeben.\n",
            ['taken', 'username'] => "Benutzername ist bereits vergeben.\n",
            ['invalid', 'username'] => "Benutzername: 2 bis 40 Zeichen aus a-z, A-Z, 0-9, Punkt, Bindestrich, Unterstrich.\n",
            ['invalid', 'newPassword'] => "Ungültiges Passwort.\n",
            default => "Gültige E-Mail angeben.\n",
        });
        exit(1);
    }
    echo "Konto angelegt.\n";
    exit;
}
if ($command === 'migrate') {
    $accounts = $app->accounts->all();
    foreach ($accounts as $account) { $app->store($account->id); }
    echo "Kontendatenbank und " . count($accounts) . " Nutzer-Datenbanken auf aktuellem Stand.\n";
    exit;
}
if ($command !== 'notify') { fwrite(STDERR, "Befehle: add-user EMAIL [BENUTZERNAME] | set-username EMAIL BENUTZERNAME | migrate | notify\n"); exit(1); }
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
