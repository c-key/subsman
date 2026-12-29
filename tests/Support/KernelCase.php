<?php
declare(strict_types=1);
namespace SubsMan\Tests;

use Nyholm\Psr7\ServerRequest;
use PHPUnit\Framework\TestCase;
use Psr\Http\Message\ResponseInterface;
use SubsMan\Application\Dto\Account;
use SubsMan\Infrastructure\Installation;
use SubsMan\Presentation\Http\{HttpError, Kernel};

/** A real installation in a temporary folder. Anna is the first account and therefore an admin, Bernd an editor. */
abstract class KernelCase extends TestCase
{
    protected const string PASSWORD = 'only-for-this-test';
    protected string $folder;
    protected Installation $app;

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
    protected function install(array $config = []): Installation
    {
        file_put_contents($this->folder . '/config.php', '<?php return ' . var_export($config + ['data' => $this->folder . '/data', 'design' => 'forest'], true) . ';');
        putenv('SUBSMAN_CONFIG=' . $this->folder . '/config.php');
        return new Installation();
    }

    /** @param array<string, mixed> $body */
    protected function send(string $method, string $route, array $body = [], string $https = 'on', array $query = []): ResponseInterface
    {
        if (session_status() === PHP_SESSION_ACTIVE) { session_write_close(); }
        $server = ['SCRIPT_NAME' => '/subsman/api.php', 'REMOTE_ADDR' => '192.0.2.1', 'HTTPS' => $https];
        $request = new ServerRequest($method, 'https://localhost/api.php', ['Content-Type' => 'application/json', 'X-Vertragsplaner' => '1'], json_encode((object)$body, JSON_THROW_ON_ERROR), serverParams: $server);
        return new Kernel($this->app)->handle($request->withQueryParams(['route' => $route] + $query));
    }

    /** @param array<string, mixed> $body */
    protected function rejected(int $status, string $code, string $method, string $route, array $body = [], string $https = 'on', array $query = []): void
    {
        try { $this->send($method, $route, $body, $https, $query); } catch (\Throwable $cause) {
            $error = HttpError::fromException($cause);
            self::assertSame([$status, $code], [$error->status, $error->key]);
            return;
        }
        self::fail('Anfrage wurde angenommen.');
    }

    /** @return array<string, mixed> */
    protected function read(string $route, array $query = []): array { return json_decode((string)$this->send('GET', $route, query: $query)->getBody(), true, flags: JSON_THROW_ON_ERROR); }

    protected function signIn(string $login = 'Anna', string $password = self::PASSWORD): void { $this->send('POST', 'login', ['login' => $login, 'password' => $password]); }
}
