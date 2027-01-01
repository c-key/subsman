<?php
declare(strict_types=1);

use PHPUnit\Framework\Attributes\{DataProvider, Group, PreserveGlobalState, RunTestsInSeparateProcesses};
use SubsMan\Application\Dto\Account;
use SubsMan\Presentation\Http\HttpError;
use SubsMan\Tests\KernelCase;

/** Sign-in, sessions and separation of accounts with a real installation in a temporary folder. PHP allows one session per process. */
#[Group('classic'), Group('process')]
#[RunTestsInSeparateProcesses]
#[PreserveGlobalState(false)]
final class KernelTest extends KernelCase
{
    public function testSignInOpensOnlyTheOwnAccount(): void
    {
        $this->rejected(401, 'auth.required', 'GET', 'contracts');
        $this->signIn();
        $before = session_id();
        self::assertSame(['username' => 'Anna', 'email' => 'anna@example.org', 'role' => 'admin', 'calendar' => false, 'design' => 'forest', 'shared' => [], 'channel' => ['kind' => '', 'address' => ''], 'reminderRun' => null], $this->read('account'));
        $id = json_decode((string)$this->send('POST', 'contracts', ['name' => 'A', 'start' => '2026-01-01', 'minor' => 1])->getBody(), true)['id'];
        $this->signIn('BERND@example.org');
        self::assertNotSame($before, session_id());
        self::assertSame([], $this->read('contracts')['contracts']);
        $this->rejected(404, 'contract.not_found', 'GET', "contracts/$id");
        $this->send('POST', 'logout');
        $this->rejected(401, 'auth.required', 'GET', 'account');
    }

    public function testSessionCookieIsProtected(): void
    {
        $this->signIn();
        $cookie = session_get_cookie_params();
        self::assertSame([true, true, 'Strict', '/subsman/api/'], [$cookie['secure'], $cookie['httponly'], $cookie['samesite'], $cookie['path']]);
        self::assertSame(['1', '1'], [ini_get('session.use_strict_mode'), ini_get('session.use_only_cookies')]);
    }

    /** @return iterable<string, array{array<string, mixed>}> */
    public static function wrongCredentials(): iterable
    {
        yield 'wrong password' => [['login' => 'Anna', 'password' => 'something-else']];
        yield 'unknown account' => [['login' => 'Clara', 'password' => self::PASSWORD]];
        yield 'no password' => [['login' => 'Anna']];
        yield 'list as login' => [['login' => ['Anna'], 'password' => self::PASSWORD]];
        yield 'text after a null byte' => [['login' => 'Anna', 'password' => self::PASSWORD . "\0x"]];
    }

    /** @param array<string, mixed> $body */
    #[DataProvider('wrongCredentials')]
    public function testAllWrongCredentialsGetTheSameAnswer(array $body): void
    {
        $this->rejected(401, 'auth.invalid', 'POST', 'login', $body);
        $this->rejected(401, 'auth.required', 'GET', 'account');
    }

    /** bcrypt reads 72 bytes and would accept the longer password as well. */
    public function testPasswordLongerThanBcryptReadsIsRefused(): void
    {
        $longest = str_repeat('x', 72);
        $this->app->accounts->add(new Account(str_repeat('d', 32), 'dora@example.org', 'Dora'), password_hash($longest, PASSWORD_BCRYPT, ['cost' => 4]));
        $this->rejected(401, 'auth.invalid', 'POST', 'login', ['login' => 'Dora', 'password' => $longest . 'x']);
        $this->signIn('Dora', $longest);
        self::assertSame('Dora', $this->read('account')['username']);
    }

    public function testThirteenthAttemptIsRefusedEvenWithTheRightPassword(): void
    {
        for ($attempt = 1; $attempt <= 12; ++$attempt) { $this->rejected(401, 'auth.invalid', 'POST', 'login', ['login' => 'Anna', 'password' => 'wrong']); }
        $this->rejected(429, 'auth.limit', 'POST', 'login', ['login' => 'Anna', 'password' => self::PASSWORD]);
    }

    public function testPlainHttpNeedsPermission(): void
    {
        foreach (['', 'off', '0'] as $https) { $this->rejected(400, 'request.https', 'GET', 'contracts', https: $https); }
        $this->rejected(400, 'request.https', 'GET', 'calendar/' . str_repeat('a', 64), https: 'off');
        $this->app = $this->install(['allow_http_local' => true]);
        self::assertSame(200, $this->send('POST', 'login', ['login' => 'Anna', 'password' => self::PASSWORD], 'off')->getStatusCode());
        self::assertFalse(session_get_cookie_params()['secure']);
    }

    public function testSessionEndsAfterTwelveIdleHours(): void
    {
        $this->signIn();
        foreach ([12 * 3600 - 60 => true, 12 * 3600 + 60 => false] as $idle => $open) {
            if (session_status() !== PHP_SESSION_ACTIVE) { session_start(); }
            $_SESSION['seen'] = time() - $idle;
            session_write_close();
            if ($open) { self::assertSame('Anna', $this->read('account')['username']); }
            else { $this->rejected(401, 'auth.required', 'GET', 'account'); }
        }
    }

    public function testNewPasswordEndsOtherSessionsButNotTheCurrentOne(): void
    {
        $this->signIn();
        session_write_close();
        $other = (string)session_id();
        session_id('');
        $this->signIn();
        $new = 'another-long-password';
        $this->rejected(422, 'account.password', 'PUT', 'account', ['email' => 'anna@example.org', 'username' => 'Anna', 'newPassword' => $new, 'currentPassword' => 'wrong']);
        $this->send('PUT', 'account', ['email' => 'anna@example.org', 'username' => 'Anna', 'newPassword' => $new, 'currentPassword' => self::PASSWORD]);
        self::assertSame('Anna', $this->read('account')['username']);
        session_id($other);
        $this->rejected(401, 'auth.required', 'GET', 'account');
        $this->rejected(401, 'auth.invalid', 'POST', 'login', ['login' => 'Anna', 'password' => self::PASSWORD]);
        $this->signIn(password: $new);
        self::assertSame('Anna', $this->read('account')['username']);
    }

    public function testAccountChangeNamesTheMissingField(): void
    {
        $this->signIn();
        $response = null;
        try { $this->send('PUT', 'account', ['email' => 'anna@example.org', 'username' => 'Anna']); }
        catch (Throwable $cause) { $response = HttpError::fromException($cause)->response(); }
        self::assertSame('{"error":{"code":"account.invalid","field":"newPassword"}}', (string)$response?->getBody());
    }

    public function testCalendarAddressWorksWithoutSessionUntilItIsClosed(): void
    {
        $this->signIn();
        $key = json_decode((string)$this->send('POST', 'calendar')->getBody(), true)['key'];
        self::assertTrue($this->read('account')['calendar']);
        $this->send('POST', 'logout');
        $response = $this->send('GET', 'calendar/' . $key);
        self::assertSame('text/calendar; charset=utf-8', $response->getHeaderLine('Content-Type'));
        self::assertStringStartsWith('BEGIN:VCALENDAR', (string)$response->getBody());
        $this->signIn();
        $this->send('DELETE', 'calendar');
        $this->rejected(404, 'calendar.missing', 'GET', 'calendar/' . $key);
    }

    public function testExportIsADatabaseAndLeavesNoCopyBehind(): void
    {
        $this->signIn();
        $response = $this->send('GET', 'export');
        self::assertStringStartsWith('SQLite format 3', (string)$response->getBody());
        self::assertSame([], glob($this->folder . '/data/snap*') ?: []);
    }

    public function testDesignOfTheSignInPageNeedsNoSession(): void
    {
        self::assertSame(['design' => 'forest'], $this->read('design'));
        self::assertSame(PHP_SESSION_NONE, session_status());
    }

    public function testInstallationRefusesMissingFoldersAndForeignFileNames(): void
    {
        foreach (['', $this->folder . '/missing'] as $data) {
            try { $this->install(['data' => $data]); self::fail('Datenverzeichnis angenommen.'); }
            catch (RuntimeException $cause) { self::assertStringContainsString('Datenverzeichnis', $cause->getMessage()); }
        }
        $this->expectException(InvalidArgumentException::class);
        $this->app->store('../accounts');
    }
}
