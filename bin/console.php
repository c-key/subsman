<?php
declare(strict_types=1);
use SubsMan\Application\Access\Role;
use SubsMan\Application\Account\AccountRules;
use SubsMan\Application\Dto\Account;
use SubsMan\Application\Exception\AccountRejected;
use SubsMan\Application\UseCase\{SendReminders, UpdateRates};
use SubsMan\Infrastructure\Installation;
use SubsMan\Infrastructure\Mail\MailSenderFactory;
use SubsMan\Infrastructure\Rates\HttpRateSource;

if (PHP_SAPI !== 'cli') { exit(1); }
require dirname(__DIR__) . '/vendor/autoload.php';
$app = new Installation();
$find = static function (string $email) use ($app): Account {
    $address = strtolower(trim($email));
    $known = array_find($app->accounts->all(), static fn(Account $a): bool => $a->email === $address);
    if (!$known) { fwrite(STDERR, "Kein Konto mit dieser E-Mail.\n"); exit(1); }
    return $known;
};
$command = $argv[1] ?? '';
if ($command === 'add-user' || $command === 'set-username') {
    try {
        $email = AccountRules::email($argv[2] ?? '');
        $username = AccountRules::username($argv[3] ?? '');
        if ($command === 'set-username') {
            $app->accounts->update(new Account($find($email)->id, $email, $username));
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
if ($command === 'set-role') {
    $account = $find($argv[2] ?? '');
    $role = Role::tryFrom($argv[3] ?? '');
    if (!$role) { fwrite(STDERR, "Rollen: viewer, editor, admin.\n"); exit(1); }
    // Also lifts a block: the operator uses this command when no admin can sign in.
    if (!$app->accounts->setAccess($account->id, $role, false)) { fwrite(STDERR, "Das ist der letzte Admin. Ernenne zuerst einen anderen.\n"); exit(1); }
    echo "Rolle gespeichert.\n";
    exit;
}
if ($command === 'remove-user') {
    $account = $find($argv[2] ?? '');
    fwrite(STDERR, "Löscht das Konto und alle seine Verträge endgültig. Zur Bestätigung die E-Mail wiederholen: ");
    if (strtolower(trim((string) fgets(STDIN))) !== $account->email) { fwrite(STDERR, "Abgebrochen, nichts gelöscht.\n"); exit(1); }
    if (!$app->removeAccount($account->id)) { fwrite(STDERR, "Das ist der letzte Admin. Ernenne zuerst einen anderen.\n"); exit(1); }
    echo "Konto gelöscht.\n";
    exit;
}
if ($command === 'reset-link') {
    $key = $app->linkService->reset($find($argv[2] ?? ''), time());
    echo rtrim((string)($app->config['url'] ?? ''), '/') . "/#reset=$key\nDer Link gilt einen Tag und nur einmal. Gib ihn nur dem Inhaber des Kontos.\n";
    exit;
}
if ($command === 'migrate') {
    $accounts = $app->accounts->all();
    foreach ($accounts as $account) { $app->store($account->id); }
    echo "Kontendatenbank und " . count($accounts) . " Nutzer-Datenbanken auf aktuellem Stand.\n";
    exit;
}
if ($command === 'rates') {
    try {
        $day = new UpdateRates(new HttpRateSource((string)($app->config['rates_url'] ?? '')), $app->rates)->run($app->today(), ($argv[2] ?? '') === 'all');
    } catch (RuntimeException $error) { fwrite(STDERR, 'Kurse nicht geladen: ' . $error->getMessage() . "\n"); exit(1); }
    if (!$day) { fwrite(STDERR, "Der Kursdienst hat noch keine Kurse.\n"); exit(1); }
    echo "Kurse vom $day gespeichert.\n";
    exit;
}
if ($command !== 'notify') { fwrite(STDERR, "Befehle: add-user EMAIL [BENUTZERNAME] | set-username EMAIL BENUTZERNAME | set-role EMAIL ROLLE | remove-user EMAIL | reset-link EMAIL | migrate | rates [all] | notify\n"); exit(1); }
$lock = fopen($app->data . '/notify.lock', 'c');
if (!$lock) { throw new RuntimeException('Cron-Sperre kann nicht geöffnet werden.'); }
if (!flock($lock, LOCK_EX | LOCK_NB)) { exit; }
$today = $app->today();
$sender = MailSenderFactory::create($app->config, $app->data);
$failed = false;
foreach ($app->accounts->all() as $user) {
    // Read again, because opening the file of an account removed meanwhile would create it anew.
    if (!$app->accounts->get($user->id)?->isActiveEditor()) { continue; }
    try {
        (new SendReminders($app->store($user->id)->reminders, $sender))->run($user->email, $today);
    } catch (Throwable $e) { $failed = true; fwrite(STDERR, 'Erinnerungsfehler für Konto ' . $user->id . ' (' . $e::class . ").\n"); }
}
exit($failed ? 1 : 0);
