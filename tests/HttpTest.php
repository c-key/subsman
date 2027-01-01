<?php
declare(strict_types=1);

use Nyholm\Psr7\ServerRequest;
use PHPUnit\Framework\Attributes\{DataProvider, Group};
use PHPUnit\Framework\TestCase;
use SubsMan\Application\Exception\Conflict;
use SubsMan\Domain\ValueObject\Day;
use SubsMan\Infrastructure\Sqlite;
use SubsMan\Presentation\Http\{HttpError, JsonRequest};
use SubsMan\Tests\Api;

#[Group('classic')]
final class HttpTest extends TestCase
{
    private Api $api;

    protected function setUp(): void { $this->api = new Api(new Sqlite(':memory:'), new Day('2026-03-01')); }

    private function failure(callable $request): HttpError
    {
        try { $request(); } catch (Throwable $cause) { return HttpError::fromException($cause); }
        self::fail('Anfrage wurde angenommen.');
    }

    public function testMalformedRequestsAreRejected(): void
    {
        foreach ([['[]',400],['{',400],['null',400],[str_repeat('x',32769),413]] as [$raw,$status]) {
            self::assertSame($status, $this->failure(fn() => $this->api->send('POST', 'contracts', $raw))->status);
        }
        $error = $this->failure(fn() => $this->api->send('POST', 'contracts', '{}', ['Content-Type'=>'application/json']));
        self::assertSame([415, 'request.headers'], [$error->status, $error->key]);
    }

    public function testRouteIsThePathBelowTheFolderOfTheScript(): void
    {
        $route = static fn(string $path, string $script): string => JsonRequest::prepare(new ServerRequest('GET', $path, serverParams: ['SCRIPT_NAME'=>$script]))->getUri()->getPath();
        self::assertSame('/contracts/a', $route('/api/contracts/a?owner=b', '/api/index.php'));
        self::assertSame('/contracts', $route('/subsman/api/contracts', '/subsman/api/index.php'));
        self::assertSame('/', $route('/api/', '/api/index.php'));
        $error = $this->failure(fn() => $route('/other/contracts', '/api/index.php'));
        self::assertSame([404, 'request.route'], [$error->status, $error->key]);
    }

    public function testBodyAtTheLimitIsAccepted(): void
    {
        $body = '{"x":"' . str_repeat('a', 32768 - 8) . '"}';
        self::assertSame(32768, strlen($body));
        self::assertSame('name', $this->failure(fn() => $this->api->send('POST', 'contracts', $body))->field);
    }

    public function testUnknownRoutesAndMethods(): void
    {
        foreach (['', 'unknown', 'contracts/abc', 'contracts/' . str_repeat('a', 32) . '/x'] as $route) {
            $error = $this->failure(fn() => $this->api->send('GET', $route));
            self::assertSame([404, 'request.route'], [$error->status, $error->key]);
        }
        self::assertSame(405, $this->failure(fn() => $this->api->call('DELETE', 'contracts'))->status);
        self::assertSame(404, $this->failure(fn() => $this->api->call('GET', 'contracts/' . str_repeat('a', 32)))->status);
    }

    public function testContractEndpointsAndRevision(): void
    {
        self::assertSame(201, $this->api->send('POST', 'contracts', '{"name":"Test","start":"2026-01-01","minor":1234}')->getStatusCode());
        $path = 'contracts/' . $this->api->call('GET', 'contracts')['contracts'][0]['id'];
        $this->api->call('POST', $path . '/terms', ['revision'=>1, 'from'=>'2026-04-01', 'minor'=>1400]);
        self::assertCount(2, $this->api->call('GET', $path)['terms']);
        self::assertSame(1234, $this->api->call('GET', 'contracts')['contracts'][0]['minor']);
        $this->api->call('DELETE', $path . '/terms', ['revision'=>2, 'from'=>'2026-04-01']);
        self::assertCount(1, $this->api->call('GET', $path)['terms']);
        $this->expectException(Conflict::class);
        $this->api->call('PUT', $path, ['revision'=>1, 'name'=>'Changed']);
    }

    public function testHistoryNamesProviderPerPeriod(): void
    {
        $id = $this->api->create(['name'=>'Strom', 'start'=>'2025-01-01', 'minor'=>900, 'provider'=>'Alt']);
        $this->api->call('POST', "contracts/$id/terms", ['revision'=>1, 'from'=>'2026-01-01', 'minor'=>1000, 'provider'=>'Neu']);
        $terms = $this->api->call('GET', "contracts/$id")['terms'];
        self::assertSame([['2025-01-01', '2025-12-31', 'Alt', 900], ['2026-01-01', null, 'Neu', 1000]],
            array_map(static fn(array $t): array => [$t['from'], $t['until'], $t['provider'], $t['minor']], $terms));
        $overview = $this->api->call('GET', 'contracts');
        self::assertSame('Neu', $overview['contracts'][0]['provider']);
        self::assertSame(['Alt', 'Neu'], array_column($overview['labels'], 'name'));
    }

    /** @return iterable<string, array{string, mixed}> */
    public static function invalidFields(): iterable
    {
        yield 'script link' => ['link', 'javascript:alert(1)'];
        yield 'css in color' => ['color', 'red;}'];
        yield 'amount as text' => ['minor', '999'];
        yield 'negative amount' => ['minor', -1];
        yield 'single lead time' => ['leadDays', 14];
        yield 'lead time as text' => ['leadDays', [7, '14']];
        yield 'no lead time' => ['leadDays', []];
        yield 'flag as number' => ['reminders', 1];
        yield 'unknown unit' => ['paymentEvery', ['count'=>1, 'unit'=>'decade']];
        yield 'zero interval' => ['paymentEvery', ['count'=>0, 'unit'=>'day']];
        yield 'interval as text' => ['paymentEvery', 'month'];
        yield 'impossible day' => ['ends', '2026-02-30'];
        yield 'year beyond range' => ['ends', '9999-12-31'];
        yield 'unknown tracking' => ['tracking', 'magic'];
        yield 'long name' => ['name', str_repeat('ä', 181)];
    }

    #[DataProvider('invalidFields')]
    public function testInvalidFieldIsNamed(string $field, mixed $value): void
    {
        $error = $this->failure(fn() => $this->api->create([$field=>$value] + ['name'=>'Test', 'start'=>'2026-01-01', 'payment'=>'2026-01-01', 'minor'=>1]));
        self::assertSame([422, 'contract.invalid', $field], [$error->status, $error->key, $error->field]);
        self::assertSame([], $this->api->call('GET', 'contracts')['contracts']);
    }

    public function testExceptionsHaveStableCodes(): void
    {
        $error = HttpError::fromException(new Conflict('internal detail'));
        self::assertSame('contract.stale', $error->key);
        self::assertSame(409, $error->status);
        self::assertSame('{"error":{"code":"server.failure"}}', (string)HttpError::fromException(new RuntimeException('internal detail'))->response()->getBody());
    }
}
