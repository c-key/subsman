<?php
declare(strict_types=1);

use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\TestCase;
use SubsMan\Application\Exception\Conflict;
use SubsMan\Domain\ValueObject\Day;
use SubsMan\Infrastructure\Sqlite;
use SubsMan\Presentation\Http\{ContractController, Request};

#[Group('classic')]
final class ContractMutationTest extends TestCase
{
    private ContractController $controller;
    private string $route;

    protected function setUp(): void
    {
        $store = new Sqlite(':memory:');
        $this->controller = new ContractController($store->contracts, $store->views, new Day('2026-02-01'));
        $this->route = 'contracts';
        $this->route .= '/' . $this->request('POST', ['name'=>'Mobil', 'start'=>'2026-01-01', 'minor'=>999])['id'];
        $this->request('POST', ['revision'=>1, 'from'=>'2026-03-01', 'minor'=>1299], '/terms');
    }

    private function request(string $method, array $body = [], string $suffix = ''): array
    {
        return $this->controller->dispatch(Request::parse($method, $this->route . $suffix,
            ['CONTENT_TYPE'=>'application/json', 'HTTP_X_VERTRAGSPLANER'=>'1'], json_encode($body, JSON_THROW_ON_ERROR)));
    }

    public function testCorrectionReplacesOnlySelectedTerms(): void
    {
        $this->request('POST', ['revision'=>2, 'from'=>'2026-05-01', 'minor'=>1799], '/terms');
        $this->request('PUT', ['revision'=>3, 'from'=>'2026-03-01', 'minor'=>1199, 'tier'=>' Plus '], '/terms');
        $saved = $this->request('GET');
        self::assertSame(4, $saved['revision']);
        self::assertSame([999,1199,1799], array_column($saved['terms'], 'minor'));
        self::assertSame('Plus', $saved['terms'][1]['tier']);
    }

    public function testUpdatePreservesStartAndEntireHistory(): void
    {
        $before = $this->request('GET');
        $this->request('PUT', ['name'=>' Internet ', 'revision'=>2, 'start'=>'2025-01-01', 'minor'=>1, 'leadDays'=>0]);
        $after = $this->request('GET');
        self::assertSame('Internet', $after['name']);
        self::assertSame(0, $after['leadDays']);
        self::assertSame(3, $after['revision']);
        self::assertSame($before['start'], $after['start']);
        self::assertSame($before['terms'], $after['terms']);
    }

    public function testCorrectionCannotCreateNewDate(): void
    {
        $before = $this->request('GET');
        try {
            $this->request('PUT', ['revision'=>2, 'from'=>'2026-04-01', 'minor'=>1499], '/terms');
            self::fail('Korrektur hat ein neues Datum angelegt.');
        } catch (DomainException) {
            self::assertSame($before, $this->request('GET'));
        }
    }

    public function testRevisionMustNotBeCoercedFromString(): void
    {
        $this->expectException(Conflict::class);
        $this->request('PUT', ['name'=>'Internet', 'revision'=>'2']);
    }
}
