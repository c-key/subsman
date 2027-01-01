<?php
declare(strict_types=1);

use PHPUnit\Framework\Attributes\{DataProvider, Group, PreserveGlobalState, RunTestsInSeparateProcesses};
use SubsMan\Application\Access\Role;
use SubsMan\Application\Dto\{Account, ReminderRun};
use SubsMan\Presentation\Http\HttpError;
use SubsMan\Tests\KernelCase;

/** Roles, shared contracts and account management as seen by a client. */
#[Group('classic'), Group('process')]
#[RunTestsInSeparateProcesses]
#[PreserveGlobalState(false)]
final class AccessTest extends KernelCase
{
    private const string NONE = '00000000000000000000000000000000';
    private string $anna;
    private string $bernd;
    private string $vera;

    protected function setUp(): void
    {
        parent::setUp();
        [$this->anna, $this->bernd, $this->vera] = array_map(static fn(string $c): string => str_repeat($c, 32), ['a', 'b', 'c']);
        $this->app->accounts->add(new Account($this->vera, 'vera@example.org', 'Vera', Role::Viewer), password_hash(self::PASSWORD, PASSWORD_BCRYPT, ['cost' => 4]));
    }

    protected function tearDown(): void
    {
        foreach (glob($this->folder . '/data/mail-outbox/*') ?: [] as $file) { unlink($file); }
        if (is_dir($this->folder . '/data/mail-outbox')) { rmdir($this->folder . '/data/mail-outbox'); }
        parent::tearDown();
    }

    /** @return list<array{string, string, list<string>}> method, route and who may use it */
    private static function routes(): array
    {
        $all = ['viewer', 'editor', 'admin', 'shared'];
        $read = ['editor', 'admin', 'shared'];
        $own = ['editor', 'admin'];
        $contract = 'contracts/' . self::NONE;
        return [
            ['GET', 'account', $all], ['PUT', 'preferences', $all], ['PUT', 'reminders', $all], ['PUT', 'channel', $all],
            ['GET', 'contracts', $read], ['GET', $contract, $read], ['GET', 'statistics/2026-01/2026-02', $read], ['GET', 'agenda/2026-01', $read], ['GET', 'calendar', $read],
            ['POST', 'contracts', $own], ['PUT', $contract, $own], ['DELETE', $contract, $own], ['PUT', "$contract/cancellation", $own], ['DELETE', "$contract/cancellation", $own], ['POST', "$contract/suspend", $own], ['POST', "$contract/resume", $own],
            ['POST', "$contract/terms", $own], ['PUT', "$contract/terms", $own], ['DELETE', "$contract/terms", $own], ['PUT', "$contract/payments", $own], ['DELETE', "$contract/payments", $own],
            ['POST', 'labels', $own], ['PUT', 'labels', $own], ['DELETE', 'labels', $own], ['PUT', 'icons', $own], ['PUT', 'profiles', $own], ['PUT', 'logos', $own], ['PUT', 'templates', $own], ['DELETE', 'templates', $own], ['PUT', 'budgets', $own], ['DELETE', 'budgets', $own],
            ['GET', 'export', $own], ['POST', 'calendar', $own], ['DELETE', 'calendar', $own],
            ['GET', 'shares', $own], ['POST', 'shares', $own], ['DELETE', 'shares/' . self::NONE, $own],
            ['GET', 'users', ['admin']], ['PUT', 'users/' . self::NONE, ['admin']], ['DELETE', 'users/' . self::NONE, ['admin']], ['POST', 'users/' . self::NONE . '/reset', ['admin']],
            ['POST', 'invitations', ['admin']], ['DELETE', 'invitations/' . str_repeat('0', 64), ['admin']],
            ['GET', 'unknown', $own],
        ];
    }

    /** @return iterable<string, array{string, string}> */
    public static function visitors(): iterable
    {
        yield 'viewer' => ['viewer', 'Vera'];
        yield 'editor' => ['editor', 'Bernd'];
        yield 'admin' => ['admin', 'Anna'];
        yield 'shared contracts' => ['shared', 'Vera'];
    }

    #[DataProvider('visitors')]
    public function testRoutesAreOpenOnlyToTheirRoles(string $visitor, string $login): void
    {
        $this->app->shares->add($this->bernd, $this->vera);
        $this->signIn($login);
        foreach (self::routes() as [$method, $route, $allowed]) {
            $error = null;
            try { $this->send($method, $route, query: $visitor === 'shared' ? ['owner' => $this->bernd] : []); }
            catch (Throwable $cause) { $error = HttpError::fromException($cause); }
            // Any other error means that the request got past the check and names nothing real.
            self::assertSame(!in_array($visitor, $allowed, true), $error?->key === 'access.denied', "$method $route");
            self::assertLessThan(500, $error->status ?? 200, "$method $route");
        }
    }

    public function testViewerSeesSharedContractsUntilTheOwnerEndsIt(): void
    {
        $this->signIn('Bernd');
        $id = json_decode((string)$this->send('POST', 'contracts', ['name' => 'Strom', 'start' => '2026-01-01', 'minor' => 999, 'notes' => 'Zähler im Keller'])->getBody(), true)['id'];
        $this->rejected(422, 'share.unknown', 'POST', 'shares', ['login' => 'niemand']);
        $this->rejected(422, 'share.unknown', 'POST', 'shares', ['login' => 'Bernd']);
        $this->send('POST', 'shares', ['login' => 'vera@example.org']);
        $this->send('POST', 'shares', ['login' => 'Vera']);
        self::assertSame(['viewers' => [['id' => $this->vera, 'name' => 'Vera']]], $this->read('shares'));

        $this->signIn('Vera');
        self::assertSame(['viewer', [['id' => $this->bernd, 'name' => 'Bernd', 'reminders' => false]]], array_values(array_intersect_key($this->read('account'), ['role' => 0, 'shared' => 0])));
        self::assertSame('Zähler im Keller', $this->read("contracts/$id", ['owner' => $this->bernd])['notes']);
        $this->rejected(403, 'access.denied', 'DELETE', "contracts/$id", ['revision' => 1], query: ['owner' => $this->bernd]);
        foreach ([$this->anna, self::NONE, '', '../accounts', [$this->bernd]] as $owner) { $this->rejected(403, 'access.denied', 'GET', 'contracts', query: ['owner' => $owner]); }

        $this->signIn('Bernd');
        $this->send('DELETE', 'shares/' . $this->vera);
        $this->signIn('Vera');
        $this->rejected(403, 'access.denied', 'GET', 'contracts', query: ['owner' => $this->bernd]);
        self::assertSame([], $this->read('account')['shared']);
    }

    public function testViewerKeepsPreferencesOfItsOwn(): void
    {
        $this->app->shares->add($this->bernd, $this->vera);
        $this->signIn('Vera');
        $this->send('PUT', 'preferences', ['layout' => 'table'], query: ['owner' => $this->bernd]);
        self::assertSame('table', $this->read('contracts', ['owner' => $this->bernd])['layout']);
        $this->signIn('Bernd');
        self::assertSame('cards', $this->read('contracts')['layout']);
    }

    public function testViewerChoosesRemindersPerOwner(): void
    {
        $this->app->shares->add($this->anna, $this->vera);
        $this->app->shares->add($this->bernd, $this->vera);
        $this->signIn('Vera');
        $this->send('PUT', 'reminders', ['owner' => $this->bernd, 'reminders' => true]);
        self::assertSame(['Anna' => false, 'Bernd' => true], array_column($this->read('account')['shared'], 'reminders', 'name'));
        $this->send('PUT', 'reminders', ['owner' => $this->bernd, 'reminders' => false]);
        self::assertSame(['Anna' => false, 'Bernd' => false], array_column($this->read('account')['shared'], 'reminders', 'name'));
        foreach ([$this->vera, self::NONE] as $owner) { $this->rejected(403, 'access.denied', 'PUT', 'reminders', ['owner' => $owner, 'reminders' => true]); }
    }

    public function testChannelIsSavedOnlyAfterATestMessage(): void
    {
        $this->signIn('Vera');
        $address = 'https://ntfy.example.org/vera';
        $mail = ['kind' => '', 'address' => ''];
        self::assertSame($mail, $this->read('account')['channel']);
        foreach (['https://127.0.0.1/hook', 'https://localhost:8443'] as $internal) { $this->rejected(502, 'channel.failed', 'PUT', 'channel', ['kind' => 'webhook', 'address' => $internal]); }
        $this->rejected(422, 'account.invalid', 'PUT', 'channel', ['kind' => 'ntfy', 'address' => 'http://ntfy.example.org/vera']);
        $this->rejected(422, 'contract.invalid', 'PUT', 'channel', ['kind' => 'pigeon', 'address' => $address]);
        self::assertSame($mail, $this->read('account')['channel']);

        $this->app = $this->install(['mail_transport' => 'file']);
        $this->signIn('Vera');
        $this->send('PUT', 'channel', ['kind' => 'ntfy', 'address' => $address]);
        self::assertSame(['kind' => 'ntfy', 'address' => $address], $this->read('account')['channel']);
        self::assertSame("An: ntfy $address\nBetreff: SubsMan: Testnachricht\n\nHier kommen ab jetzt deine Erinnerungen an.\n", (string)file_get_contents((glob($this->folder . '/data/mail-outbox/*') ?: [''])[0]));
        $this->signIn('Bernd');
        self::assertSame($mail, $this->read('account')['channel']);
        $this->signIn('Vera');
        $this->send('PUT', 'channel', ['kind' => '']);
        self::assertSame($mail, $this->read('account')['channel']);
        self::assertCount(1, glob($this->folder . '/data/mail-outbox/*') ?: []);
    }

    public function testLastReminderRunIsShownWithNumbersOnlyToAdmins(): void
    {
        $this->signIn();
        self::assertNull($this->read('account')['reminderRun']);
        $this->app->reminderRuns->save(new ReminderRun(1_800_000_000, 1, 0));
        $this->app->reminderRuns->save(new ReminderRun(1_800_086_400, 3, 2));
        self::assertSame(['finished' => '2027-01-16T08:00:00Z', 'sent' => 3, 'failed' => 2], $this->read('account')['reminderRun']);
        $this->signIn('Bernd');
        self::assertSame(['finished' => '2027-01-16T08:00:00Z'], $this->read('account')['reminderRun']);
    }

    public function testBlockTakesEffectOnTheNextRequest(): void
    {
        $this->app->shares->add($this->bernd, $this->vera);
        $this->signIn('Bernd');
        $key = json_decode((string)$this->send('POST', 'calendar')->getBody(), true)['key'];
        $this->app->accounts->setAccess($this->bernd, Role::Editor, true);
        $this->rejected(401, 'auth.required', 'GET', 'contracts');
        $this->rejected(404, 'calendar.missing', 'GET', 'calendar/' . $key);
        $this->rejected(401, 'auth.invalid', 'POST', 'login', ['login' => 'Bernd', 'password' => 'wrong']);
        $this->rejected(403, 'auth.blocked', 'POST', 'login', ['login' => 'Bernd', 'password' => self::PASSWORD]);
        $this->signIn('Vera');
        $this->rejected(403, 'access.denied', 'GET', 'contracts', query: ['owner' => $this->bernd]);
        $this->app->accounts->setAccess($this->bernd, Role::Editor, false);
        self::assertSame(200, $this->send('GET', 'calendar/' . $key)->getStatusCode());
        // As a viewer Bernd has no contracts of his own any more, so nobody else sees them either.
        $this->app->accounts->setAccess($this->bernd, Role::Viewer, false);
        $this->rejected(404, 'calendar.missing', 'GET', 'calendar/' . $key);
        $this->rejected(403, 'access.denied', 'GET', 'contracts', query: ['owner' => $this->bernd]);
    }

    public function testAdminChangesAccountsButNeverTheLastAdmin(): void
    {
        $this->signIn();
        $this->rejected(409, 'user.last_admin', 'PUT', "users/$this->anna", ['role' => 'editor']);
        $this->rejected(409, 'user.last_admin', 'PUT', "users/$this->anna", ['role' => 'admin', 'blocked' => true]);
        $this->rejected(404, 'user.missing', 'PUT', 'users/' . self::NONE, ['role' => 'editor']);
        $this->rejected(422, 'contract.invalid', 'PUT', "users/$this->bernd", ['role' => 'owner']);
        $this->send('PUT', "users/$this->bernd", ['role' => 'editor', 'blocked' => true]);
        $this->send('PUT', "users/$this->bernd", ['role' => 'admin']);
        self::assertSame([['Anna', 'admin', false], ['Bernd', 'admin', true], ['Vera', 'viewer', false]], array_map(static fn(array $u): array => [$u['username'], $u['role'], $u['blocked']], $this->read('users')['users']));
        $this->rejected(409, 'user.last_admin', 'PUT', "users/$this->anna", ['role' => 'editor']);
        $this->send('PUT', "users/$this->bernd", ['role' => 'admin', 'blocked' => false]);
        $this->send('PUT', "users/$this->anna", ['role' => 'editor']);
        $this->rejected(403, 'access.denied', 'GET', 'users');
    }

    public function testAdminRemovesAnAccountWithAllItsData(): void
    {
        $this->app->shares->add($this->bernd, $this->vera);
        $this->app->shares->add($this->anna, $this->bernd);
        $this->signIn('Bernd');
        $calendar = json_decode((string)$this->send('POST', 'calendar')->getBody(), true)['key'];
        $link = $this->app->linkService->reset($this->app->accounts->get($this->bernd) ?? self::fail(), time());
        $file = "$this->folder/data/user-$this->bernd.sqlite";
        self::assertFileExists($file);
        $session = $_SESSION;
        gc_collect_cycles();

        $this->signIn();
        $this->rejected(404, 'user.missing', 'DELETE', 'users/' . self::NONE);
        $this->rejected(403, 'access.denied', 'DELETE', "users/$this->anna");
        $this->send('DELETE', "users/$this->bernd");
        self::assertFileDoesNotExist($file);
        self::assertSame(['Anna', 'Vera'], array_column($this->read('users')['users'], 'username'));
        self::assertSame([], $this->read('shares')['viewers']);
        $this->rejected(404, 'user.missing', 'DELETE', "users/$this->bernd");
        $this->rejected(404, 'calendar.missing', 'GET', 'calendar/' . $calendar);
        $this->rejected(410, 'link.invalid', 'POST', 'link', ['key' => $link]);
        $this->rejected(401, 'auth.invalid', 'POST', 'login', ['login' => 'Bernd', 'password' => self::PASSWORD]);
        // Without a file, because the account never opened the application.
        $this->send('DELETE', "users/$this->vera");

        session_start();
        $_SESSION = $session;
        $this->rejected(401, 'auth.required', 'GET', 'contracts');
        self::assertFileDoesNotExist($file);
    }

    public function testAccountStaysWhenItsFileCannotBeDeleted(): void
    {
        // A folder cannot be removed like a file, on any system.
        $file = "$this->folder/data/user-$this->bernd.sqlite";
        mkdir($file);
        try {
            $this->app->removeAccount($this->bernd);
            self::fail('Löschen wurde gemeldet.');
        } catch (RuntimeException $cause) { self::assertSame('Nutzer-Datenbank nicht gelöscht.', $cause->getMessage()); }
        finally { rmdir($file); }
        self::assertNotNull($this->app->accounts->get($this->bernd));
        self::assertTrue($this->app->removeAccount($this->bernd));
    }

    public function testInvitationCreatesASignedInAccountOnce(): void
    {
        $this->signIn();
        $key = json_decode((string)$this->send('POST', 'invitations', ['name' => 'Oma', 'role' => 'viewer', 'days' => 7, 'share' => true])->getBody(), true)['key'];
        $open = $this->read('users')['invitations'];
        self::assertSame([['Oma', 'viewer', true, 'Anna']], array_map(static fn(array $i): array => [$i['name'], $i['role'], $i['share'], $i['by']], $open));
        self::assertStringNotContainsString($key, json_encode($open, JSON_THROW_ON_ERROR));
        $this->send('POST', 'logout');

        self::assertSame('{"purpose":"invite","name":"Oma","role":"viewer"}', (string)$this->send('POST', 'link', ['key' => $key])->getBody());
        $data = ['key' => $key, 'email' => 'oma@example.org', 'username' => 'Oma', 'password' => 'a-long-password'];
        $this->rejected(409, 'account.taken', 'POST', 'redeem', ['email' => 'ANNA@example.org'] + $data);
        $this->rejected(422, 'account.invalid', 'POST', 'redeem', ['password' => 'short'] + $data);
        $this->rejected(422, 'account.invalid', 'POST', 'redeem', ['password' => null] + $data);
        $this->send('POST', 'redeem', $data);
        $account = $this->read('account');
        self::assertSame(['Oma', 'viewer', [['id' => $this->anna, 'name' => 'Anna', 'reminders' => false]]], [$account['username'], $account['role'], $account['shared']]);
        $this->rejected(410, 'link.invalid', 'POST', 'redeem', ['email' => 'two@example.org', 'username' => ''] + $data);
        $this->rejected(410, 'link.invalid', 'POST', 'link', ['key' => $key]);
        $this->rejected(410, 'link.invalid', 'POST', 'link', ['key' => [$key]]);
    }

    public function testAccountsNameTheAdminWhoInvitedThem(): void
    {
        $this->app->accounts->setAccess($this->bernd, Role::Admin, false);
        $this->signIn('Bernd');
        $key = json_decode((string)$this->send('POST', 'invitations', ['name' => 'Oma', 'role' => 'viewer', 'days' => 7])->getBody(), true)['key'];
        $this->send('POST', 'logout');
        $before = time();
        $this->send('POST', 'redeem', ['key' => $key, 'email' => 'oma@example.org', 'username' => 'Oma', 'password' => 'a-long-password']);
        $this->signIn();
        $invited = fn(): array => array_column($this->read('users')['users'], 'invited', 'username');
        ['Oma' => $oma, 'Anna' => $anna] = $invited();
        self::assertSame('Bernd', $oma['by']);
        self::assertEqualsWithDelta($before, strtotime($oma['on']), 10);
        self::assertNull($anna);

        $this->app->accounts->update(new Account($this->bernd, 'bernd@example.org', 'Bernhard'));
        self::assertSame('Bernhard', $invited()['Oma']['by']);
        $this->send('DELETE', "users/$this->bernd");
        self::assertSame(['by' => 'Bernd', 'on' => $oma['on']], $invited()['Oma']);
    }

    public function testWithdrawnInvitationIsInvalid(): void
    {
        $this->signIn();
        $key = json_decode((string)$this->send('POST', 'invitations', ['name' => 'Oma', 'role' => 'editor', 'days' => 1])->getBody(), true)['key'];
        $this->send('DELETE', 'invitations/' . $this->read('users')['invitations'][0]['id']);
        self::assertSame([], $this->read('users')['invitations']);
        $this->rejected(410, 'link.invalid', 'POST', 'link', ['key' => $key]);
    }

    public function testPasswordLinkGoesOnlyToTheOwner(): void
    {
        $this->app = $this->install(['mail_transport' => 'file', 'url' => 'https://example.org/subsman/']);
        $this->signIn();
        self::assertSame('{"ok":true}', (string)$this->send('POST', "users/$this->bernd/reset")->getBody());
        $mail = (string)file_get_contents((glob($this->folder . '/data/mail-outbox/*') ?: [''])[0]);
        self::assertStringStartsWith('An: bernd@example.org', $mail);
        self::assertSame(1, preg_match('~https://example\.org/subsman/#reset=([a-f0-9]{64})\s~', $mail, $match));
        self::assertSame('{"purpose":"reset","name":"Bernd","role":"editor"}', (string)$this->send('POST', 'link', ['key' => $match[1]])->getBody());
        $this->send('POST', 'redeem', ['key' => $match[1], 'password' => 'a-new-long-password']);
        self::assertSame('Bernd', $this->read('account')['username']);
        $this->rejected(401, 'auth.invalid', 'POST', 'login', ['login' => 'Bernd', 'password' => self::PASSWORD]);
        $this->signIn('Bernd', 'a-new-long-password');
    }

    public function testPasswordLinkNeedsAnAddressAndWorkingMail(): void
    {
        $this->signIn();
        $invitation = ['name' => 'Oma', 'role' => 'viewer', 'days' => 7, 'email' => 'oma@example.org'];
        $this->rejected(409, 'mail.unavailable', 'POST', "users/$this->bernd/reset");
        $this->rejected(409, 'mail.unavailable', 'POST', 'invitations', $invitation);
        $this->app = $this->install(['url' => 'https://example.org', 'smtp' => ['host' => '127.0.0.1', 'port' => 1, 'username' => '', 'password' => '', 'from' => 'test@example.org', 'security' => '']]);
        $this->rejected(502, 'mail.failed', 'POST', "users/$this->bernd/reset");
        $this->rejected(502, 'mail.failed', 'POST', 'invitations', $invitation);
        $this->rejected(422, 'account.invalid', 'POST', 'invitations', ['email' => 'oma'] + $invitation);
        self::assertSame([], $this->read('users')['invitations']);
    }

    public function testMailedInvitationIsNotShownToTheAdmin(): void
    {
        $this->app = $this->install(['mail_transport' => 'file', 'url' => 'https://example.org/subsman/']);
        $this->signIn();
        $answer = $this->send('POST', 'invitations', ['name' => 'Oma', 'role' => 'viewer', 'days' => 7, 'email' => 'oma@example.org']);
        self::assertSame([201, '{"key":null}'], [$answer->getStatusCode(), (string)$answer->getBody()]);
        self::assertStringNotContainsString('oma@example.org', (string)$this->send('GET', 'users')->getBody());
        $mail = (string)file_get_contents((glob($this->folder . '/data/mail-outbox/*') ?: [''])[0]);
        self::assertStringStartsWith('An: oma@example.org', $mail);
        self::assertStringContainsString('Anna lädt dich zu SubsMan ein.', $mail);
        self::assertSame(1, preg_match('~https://example\.org/subsman/#invite=([a-f0-9]{64})\s~', $mail, $match));
        self::assertSame('{"purpose":"invite","name":"Oma","role":"viewer"}', (string)$this->send('POST', 'link', ['key' => $match[1]])->getBody());
    }

    public function testLinksShareTheAttemptLimitOfTheSignIn(): void
    {
        for ($attempt = 1; $attempt <= 12; ++$attempt) { $this->rejected(410, 'link.invalid', 'POST', $attempt % 2 ? 'link' : 'redeem', ['key' => 'x', 'password' => 'a-long-password']); }
        $this->rejected(429, 'auth.limit', 'POST', 'link', ['key' => 'x']);
        $this->rejected(429, 'auth.limit', 'POST', 'redeem', ['key' => 'x', 'password' => 'a-long-password']);
        $this->rejected(400, 'request.https', 'POST', 'link', ['key' => 'x'], 'off');
    }
}
