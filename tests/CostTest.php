<?php
declare(strict_types=1);

use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\TestCase;
use SubsMan\Domain\ValueObject\Day;
use SubsMan\Infrastructure\Sqlite;
use SubsMan\Presentation\Http\HttpError;
use SubsMan\Tests\Api;

/** Data behind the charts and budgets. */
#[Group('classic')]
final class CostTest extends TestCase
{
    private const array MONTH = ['count' => 1, 'unit' => 'month'];
    private const array YEAR = ['count' => 1, 'unit' => 'year'];
    private Api $api;

    protected function setUp(): void { $this->api = new Api(new Sqlite(':memory:'), new Day('2026-03-15')); }

    private function create(array $data): string
    {
        return $this->api->create($data + ['name' => 'A', 'start' => '2025-01-10', 'payment' => '2025-01-10', 'paymentEvery' => self::MONTH, 'trackedFrom' => '2026-01-01', 'minor' => 1000]);
    }

    /** @return array<string, int> */
    private function payments(string $currency = 'EUR'): array
    {
        $rows = array_filter($this->api->call('GET', 'statistics')['payments'], static fn(array $r): bool => $r['currency'] === $currency);
        return array_column($rows, 'minor', 'month');
    }

    /** @return array<string, int> */
    private function trend(): array { return array_column($this->api->call('GET', 'statistics')['trend'], 'yearlyMinor', 'month'); }

    private function failure(callable $request): HttpError
    {
        try { $request(); } catch (Throwable $cause) { return HttpError::fromException($cause); }
        self::fail('Anfrage wurde angenommen.');
    }

    public function testPaymentsCoverElevenMonthsBackAndAheadWithThePriceOfTheirDate(): void
    {
        $id = $this->create([]);
        $this->api->call('POST', "contracts/$id/terms", ['revision' => 1, 'from' => '2026-05-01', 'minor' => 1200]);
        $months = $this->payments();
        self::assertSame(['2025-04', '2027-02', 23], [array_key_first($months), array_key_last($months), count($months)]);
        self::assertSame([1000, 1200], [$months['2026-04'], $months['2026-05']]);
        self::assertSame([12000, 14400], [$this->trend()['2026-04'], $this->trend()['2026-05']]);
    }

    public function testRecordedAmountReplacesThePriceAndSkippedPaymentsDoNotCount(): void
    {
        $id = $this->create([]);
        $this->api->call('PUT', "contracts/$id/payments", ['revision' => 1, 'due' => '2026-01-10', 'minor' => 700, 'currency' => 'EUR', 'status' => 'paid', 'paidOn' => '2026-01-12']);
        $this->api->call('PUT', "contracts/$id/payments", ['revision' => $this->api->call('GET', "contracts/$id")['revision'], 'due' => '2026-02-10', 'minor' => 1000, 'currency' => 'EUR', 'status' => 'skipped']);
        $months = $this->payments();
        self::assertSame(700, $months['2026-01']);
        self::assertArrayNotHasKey('2026-02', $months);
        self::assertSame(1000, $months['2026-03']);
    }

    public function testCurrenciesStaySeparateAndSeveralPaymentsOfAMonthAreAdded(): void
    {
        $this->create(['paymentEvery' => ['count' => 1, 'unit' => 'week'], 'payment' => '2026-03-02', 'start' => '2026-03-02', 'minor' => 100]);
        $this->create(['currency' => 'USD', 'paymentEvery' => self::YEAR, 'minor' => 5000]);
        self::assertSame(500, $this->payments()['2026-03']);
        self::assertSame(['2026-01' => 5000, '2027-01' => 5000], $this->payments('USD'));
    }

    public function testPauseAndEndStopTheCosts(): void
    {
        $paused = $this->create([]);
        $this->api->call('POST', "contracts/$paused/suspend", ['revision' => 1]);
        $this->create(['currency' => 'USD', 'ends' => '2026-04-30']);
        $months = $this->payments();
        self::assertSame('2026-03', array_key_last($months));
        self::assertSame('2026-04', array_key_last($this->payments('USD')));
        $trend = array_filter($this->api->call('GET', 'statistics')['trend'], static fn(array $r): bool => $r['currency'] === 'EUR');
        self::assertSame('2026-02', array_last($trend)['month']);
        self::assertSame([null], array_values(array_column(array_filter($this->api->call('GET', 'contracts')['contracts'], static fn(array $c): bool => $c['id'] === $paused), 'yearlyMinor')));
    }

    private function budgets(): array { return $this->api->call('GET', 'contracts')['budgets']; }

    public function testBudgetIsStoredReplacedAndRemoved(): void
    {
        $this->api->call('POST', 'labels', ['kind' => 'category', 'name' => 'Medien']);
        $this->api->call('PUT', 'budgets', ['currency' => 'EUR', 'minor' => 10000]);
        $this->api->call('PUT', 'budgets', ['currency' => 'EUR', 'minor' => 2000, 'category' => 'Medien']);
        $this->api->call('PUT', 'budgets', ['currency' => 'EUR', 'minor' => 12000]);
        self::assertSame([['category' => '', 'currency' => 'EUR', 'minor' => 12000], ['category' => 'Medien', 'currency' => 'EUR', 'minor' => 2000]], $this->budgets());
        $this->api->call('DELETE', 'budgets', ['currency' => 'EUR']);
        self::assertSame(['Medien'], array_column($this->budgets(), 'category'));
    }

    public function testBudgetFollowsItsCategory(): void
    {
        foreach (['Medein', 'Presse'] as $name) { $this->api->call('POST', 'labels', ['kind' => 'category', 'name' => $name]); }
        $this->api->call('PUT', 'budgets', ['currency' => 'EUR', 'minor' => 2000, 'category' => 'Medein']);
        $this->api->call('PUT', 'labels', ['kind' => 'category', 'from' => 'Medein', 'to' => 'Medien']);
        $this->api->call('PUT', 'budgets', ['currency' => 'EUR', 'minor' => 500, 'category' => 'Presse']);
        $this->api->call('PUT', 'labels', ['kind' => 'category', 'from' => 'Presse', 'to' => 'Medien']);
        self::assertSame([['category' => 'Medien', 'currency' => 'EUR', 'minor' => 2000]], $this->budgets());
        $this->api->call('DELETE', 'labels', ['kind' => 'category', 'name' => 'Medien']);
        self::assertSame([], $this->budgets());
    }

    public function testInvalidBudgetsAreRejected(): void
    {
        $valid = ['currency' => 'EUR', 'minor' => 100];
        foreach ([['minor', 0], ['minor', '5'], ['currency', 'euro']] as [$field, $value]) {
            self::assertSame($field, $this->failure(fn() => $this->api->call('PUT', 'budgets', [$field => $value] + $valid))->field);
        }
        self::assertSame('label.missing', $this->failure(fn() => $this->api->call('PUT', 'budgets', ['category' => 'Unbekannt'] + $valid))->key);
        self::assertSame([], $this->budgets());
    }
}
