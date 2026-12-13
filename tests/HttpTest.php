<?php
declare(strict_types=1);

use PHPUnit\Framework\TestCase;
use SubsMan\Application\Exception\Conflict;
use SubsMan\Domain\ValueObject\Day;
use SubsMan\Infrastructure\Sqlite;
use SubsMan\Presentation\Http\{ContractController, HttpError, Request};

final class HttpTest extends TestCase
{
    private const HEADERS = ['CONTENT_TYPE'=>'application/json; charset=utf-8','HTTP_X_VERTRAGSPLANER'=>'1'];

    public function testMalformedRequestsAreRejected(): void
    {
        foreach ([['[]',400],['{',400],['null',400],[str_repeat('x',32769),413]] as [$raw,$status]) {
            try {
                Request::parse('POST','contracts',self::HEADERS,$raw);
                self::fail('Invalid request accepted');
            } catch (HttpError $e) { self::assertSame($status, $e->status); }
        }
        $this->expectException(HttpError::class);
        $this->expectExceptionMessage('request.headers');
        Request::parse('POST','contracts',['CONTENT_TYPE'=>'application/json'],'{}');
    }

    public function testContractEndpointsAndRevision(): void
    {
        $store = new Sqlite(':memory:');
        $controller = new ContractController($store->contracts, $store->views, new Day('2026-03-01'));
        $send = static fn(string $method, string $path, string $raw = '') => $controller->dispatch(Request::parse($method,$path,self::HEADERS,$raw));
        $created = $send('POST','contracts','{"name":"Test","start":"2026-01-01","minor":1234}');
        $path = 'contracts/' . $created['id'];
        $send('POST',$path.'/terms','{"revision":1,"from":"2026-04-01","minor":1400}');
        self::assertCount(2,$send('GET',$path)['terms']);
        self::assertSame(1234,$send('GET','contracts')['contracts'][0]['minor']);
        $send('DELETE',$path.'/terms','{"revision":2,"from":"2026-04-01"}');
        self::assertCount(1,$send('GET',$path)['terms']);
        $this->expectException(Conflict::class);
        $send('PUT',$path,'{"revision":1,"name":"Changed"}');
    }

    public function testExceptionsHaveStableCodes(): void
    {
        $error = HttpError::fromException(new Conflict('internal detail'));
        self::assertSame('contract.stale',$error->key);
        self::assertSame(409,$error->status);
        self::assertSame('server.failure',HttpError::fromException(new RuntimeException('internal detail'))->key);
    }
}
