<?php
declare(strict_types=1);

use PHPUnit\Framework\Attributes\{DataProvider, Group};
use PHPUnit\Framework\TestCase;
use SubsMan\Application\Dto\DayRates;
use SubsMan\Application\Port\RateSource;
use SubsMan\Application\UseCase\UpdateRates;
use SubsMan\Domain\ValueObject\Day;
use SubsMan\Infrastructure\Rates\HttpRateSource;
use SubsMan\Infrastructure\Sqlite;
use SubsMan\Presentation\Http\HttpError;
use SubsMan\Tests\Api;

#[Group('classic')]
final class RateTest extends TestCase
{
    private Api $api;

    protected function setUp(): void { $this->api = new Api(new Sqlite(':memory:'), new Day('2026-03-15')); }

    private static function day(string $day, string $rate): DayRates { return new DayRates(new Day($day), ['USD' => $rate]); }

    /** @param list<DayRates> $days */
    private static function source(array $days): RateSource
    {
        return new class($days) implements RateSource {
            /** @var list<string> */
            public array $asked = [];
            /** @param list<DayRates> $days */
            public function __construct(private readonly array $days) {}
            #[\Override]
            public function fetch(Day $from, Day $to): array
            {
                $this->asked[] = "$from..$to";
                return array_values(array_filter($this->days, static fn(DayRates $d): bool => !$d->day->isBefore($from) && !$to->isBefore($d->day)));
            }
        };
    }

    public function testTheFirstRunLoadsEveryYearAndLaterRunsTheCurrentMonth(): void
    {
        $source = self::source([self::day('1999-01-04', '1.18'), self::day('2026-01-30', '1.1'), self::day('2026-02-27', '1.2')]);
        $update = new UpdateRates($source, $this->api->rates);
        self::assertSame('2026-02-27', (string)$update->run(new Day('2026-02-28')));
        self::assertCount(28, $source->asked);
        self::assertSame(['1999-01-01..1999-12-31', '2026-01-01..2026-02-28'], [$source->asked[0], $source->asked[27]]);
        $update->run(new Day('2026-03-01'));
        self::assertSame(['2026-02-01..2026-03-01'], array_slice($source->asked, 28));
        $update->run(new Day('2026-03-01'), true);
        self::assertCount(57, $source->asked);
        $update->run(new Day('2027-01-01'));
        self::assertSame(['2026-02-01..2026-12-31', '2027-01-01..2027-01-01'], array_slice($source->asked, 57));
    }

    public function testWithoutRatesThereIsNoLatestDay(): void
    {
        self::assertNull(new UpdateRates(self::source([]), $this->api->rates)->run(new Day('1999-01-01')));
        self::assertNull($this->api->call('GET', 'contracts')['rates']);
        self::assertSame('{}', json_encode(json_decode((string)$this->api->send('GET', 'statistics/2026-01/2026-02')->getBody())->rates));
    }

    public function testEachPaymentGetsTheRatesOfItsDay(): void
    {
        $this->api->create(['name' => 'A', 'start' => '2025-12-10', 'payment' => '2025-12-10', 'paymentEvery' => ['count' => 1, 'unit' => 'month'], 'trackedFrom' => '2026-03-01', 'minor' => 100]);
        // 10 January is a Saturday. December is older than all rates, 10 March newer.
        $this->api->rates->save([self::day('2026-01-09', '1.05'), self::day('2026-01-12', '1.06'), self::day('2026-02-10', '1.1')]);
        $this->api->rates->save([self::day('2026-02-10', '1.2'), self::day('2026-02-11', '1.3')]);
        self::assertSame(['2026-01-10' => ['USD' => '1.05'], '2026-02-10' => ['USD' => '1.2']], $this->api->call('GET', 'statistics/2025-12/2026-03')['rates']);
    }

    public function testOnlyCurrenciesOfTheLatestDayAreCurrent(): void
    {
        $this->api->rates->save([new DayRates(new Day('2026-02-26'), ['USD' => '1.10', 'RUB' => '90']), self::day('2026-02-27', '1.25')]);
        self::assertSame(['day' => '2026-02-27', 'rates' => ['USD' => '1.25']], $this->api->call('GET', 'contracts')['rates']);
    }

    public function testCurrencyOfSumsIsStoredAndCanBeCleared(): void
    {
        self::assertSame('', $this->api->call('GET', 'contracts')['currency']);
        foreach (['CHF', ''] as $currency) {
            $this->api->call('PUT', 'preferences', ['currency' => $currency]);
            self::assertSame($currency, $this->api->call('GET', 'contracts')['currency']);
        }
        try { $this->api->call('PUT', 'preferences', ['currency' => 'euro']); } catch (Throwable $cause) { self::assertSame('currency', HttpError::fromException($cause)->field); return; }
        self::fail('Anfrage wurde angenommen.');
    }

    public function testAnswerOfTheServiceIsRead(): void
    {
        $days = HttpRateSource::parse('{"base":"EUR","start_date":"2026-12-29","end_date":"2026-12-30","rates":{"2026-12-30":{"USD":"1.0610","JPY":"165"}}}');
        self::assertEquals([new DayRates(new Day('2026-12-30'), ['USD' => '1.0610', 'JPY' => '165'])], $days);
        self::assertSame([], HttpRateSource::parse('{"base":"EUR","rates":{}}'));
    }

    #[DataProvider('unreadable')]
    public function testUnexpectedAnswersAreRejected(string $json): void
    {
        $this->expectExceptionObject(new RuntimeException('Der Kursdienst liefert keine lesbaren Kurse.'));
        HttpRateSource::parse($json);
    }

    public static function unreadable(): array
    {
        return array_map(static fn(string $json): array => [$json], [
            '<html>', '{"error":"x"}', '{"base":"USD","rates":{}}', '{"base":"EUR","rates":{"2026-13-01":{}}}', '{"base":"EUR","rates":{"2026-12-01":"x"}}',
            '{"base":"EUR","rates":{"2026-12-01":{"USD":"0"}}}', '{"base":"EUR","rates":{"2026-12-01":{"USD":1.1}}}', '{"base":"EUR","rates":{"2026-12-01":{"<b>":"1"}}}',
        ]);
    }

    public function testOnlyEncryptedOrLocalAddressesAreAccepted(): void
    {
        foreach (['https://rates.example.org', 'https://example.org/rates/', 'http://127.0.0.1:8113/', 'http://localhost'] as $url) { self::assertInstanceOf(RateSource::class, new HttpRateSource($url)); }
        foreach (['', 'http://example.org/', 'http://localhost.example.org/', 'file:///etc/passwd', 'https://example.org/?a=b'] as $url) {
            try { new HttpRateSource($url); } catch (RuntimeException) { continue; }
            self::fail("$url wurde angenommen.");
        }
    }
}
