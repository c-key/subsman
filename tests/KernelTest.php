<?php
declare(strict_types=1);

use Nyholm\Psr7\ServerRequest;
use PHPUnit\Framework\Attributes\{DataProvider, Group, PreserveGlobalState, RunTestsInSeparateProcesses};
use PHPUnit\Framework\TestCase;
use Psr\Http\Message\ResponseInterface;
use SubsMan\Application\Dto\Account;
use SubsMan\Infrastructure\Installation;
use SubsMan\Presentation\Http\{HttpError, Kernel};

/** Sign-in, sessions and separation of accounts with a real installation in a temporary folder. PHP allows one session per process. */
#[Group('classic'), Group('process')]
#[RunTestsInSeparateProcesses]
#[PreserveGlobalState(false)]
final class KernelTest extends TestCase
{
    private const string PASSWORD = 'only-for-this-test';
    private string $folder;
    private Installation $app;

    protected function setUp(): void
    {
        $this->folder = sys_get_temp_dir() . '/subsman-' . bin2hex(random_bytes(8));
        mkdir($this->folder . '/data', recursive: true);
        mkdir($this->folder . '/sessions');
        session_save_path($this->folder . '/sessions');
        $this->app = $this->install();
        foreach (['a' => 'Anna', 'b' => 'Bernd'] as $id => $name) {
            $this->app->accounts->add(new Account(str_repeat($id, 32), strtolower($name) . '@example.org', $name), password_hash(self::PASSWORD, PASSWORD_BCRYPT, ['cost' => 4]));
        }
    }

    protected function tearDown(): void
    {
        if (session_status() === PHP_SESSION_ACTIVE) { session_write_close(); }
        unset($this->app);
        gc_collect_cycles();
        foreach (['data', 'sessions'] as $name) {
            foreach (glob("$this->folder/$name/*") ?: [] as $file) { unlink($file); }
            rmdir("$this->folder/$name");
        }
        unlink($this->folder . '/config.php');
        rmdir($this->folder);
    }

    /** @param array<string, mixed> $config */
    private function install(array $config = []): Installation
    {
        file_put_contents($this->folder . '/config.php', '<?php return ' . var_export($config + ['data' => $this->folder . '/data', 'design' => 'forest'], true) . ';');
        putenv('SUBSMAN_CONFIG=' . $this->folder . '/config.php');
        return new Installation();
    }

    /** @param array<string, mixed> $body */
    private function send(string $method, string $route, array $body = [], string $https = 'on'): ResponseInterface
    {
        if (session_status() === PHP_SESSION_ACTIVE) { session_write_close(); }
        $server = ['SCRIPT_NAME' => '/subsman/api.php', 'REMOTE_ADDR' => '192.0.2.1', 'HTTPS' => $https];
        $request = new ServerRequest($method, 'https://localhost/api.php', ['Content-Type' => 'application/json', 'X-Vertragsplaner' => '1'], json_encode((object)$body, JSON_THROW_ON_ERROR), serverParams: $server);
        return new Kernel($this->app)->handle($request->withQueryParams(['route' => $route]));
    }

    /** @param array<string, mixed> $body */
    private function rejected(int $status, string $code, string $method, string $route, array $body = [], string $https = 'on'): void
    {
        try { $this->send($method, $route, $body, $https); } catch (Throwable $cause) {
            $error = HttpError::fromException($cause);
            self::assertSame([$status, $code], [$error->status, $error->key]);
            return;
        }
        self::fail('Anfrage wurde angenommen.');
    }

    /** @return array<string, mixed> */
    private function read(string $route): array { return json_decode((string)$this->send('GET', $route)->getBody(), true, flags: JSON_THROW_ON_ERROR); }

    private function signIn(string $login = 'Anna', string $password = self::PASSWORD): void { $this->send('POST', 'login', ['login' => $login, 'password' => $password]); }

    public function testSignInOpensOnlyTheOwnAccount(): void
    {
        $this->rejected(401, 'auth.required', 'GET', 'contracts');
        $this->signIn();
        $before = session_id();
        self::assertSame(['username' => 'Anna', 'email' => 'anna@example.org', 'calendar' => false, 'design' => 'forest'], $this->read('account'));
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
        self::assertSame([true, true, 'Strict', '/subsman/'], [$cookie['secure'], $cookie['httponly'], $cookie['samesite'], $cookie['path']]);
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
