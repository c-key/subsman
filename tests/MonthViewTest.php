<?php
declare(strict_types=1);

use PHPUnit\Framework\Attributes\{DataProvider, Group};
use PHPUnit\Framework\TestCase;
use SubsMan\Domain\ValueObject\Day;
use SubsMan\Infrastructure\Sqlite;
use SubsMan\Presentation\Http\HttpError;
use SubsMan\Tests\Api;

/** Data behind the monthly calendar. */
#[Group('classic')]
final class MonthViewTest extends TestCase
{
    private const array WEEK = ['count' => 1, 'unit' => 'week'];
    private const array MONTH = ['count' => 1, 'unit' => 'month'];
    private Api $api;

    protected function setUp(): void { $this->api = new Api(new Sqlite(':memory:'), new Day('2026-03-15')); }

    private function create(array $data = []): string
    {
        return $this->api->create($data + ['name' => 'A', 'start' => '2026-01-05', 'payment' => '2026-01-05', 'paymentEvery' => self::WEEK, 'trackedFrom' => '2026-03-01', 'minor' => 1000]);
    }

    /** @return list<array> */
    private function events(string $month, ?string $kind = null): array
    {
        $events = $this->api->call('GET', "agenda/$month")['events'];
        return $kind === null ? $events : array_values(array_filter($events, static fn(array $e): bool => $e['kind'] === $kind));
    }

    public function testEveryPaymentOfTheMonthHasItsStateAndAmount(): void
    {
        $id = $this->create();
        $this->api->call('PUT', "contracts/$id/payments", ['revision' => 1, 'due' => '2026-03-02', 'minor' => 700, 'currency' => 'EUR', 'status' => 'paid', 'paidOn' => '2026-03-02']);
        self::assertSame(
            [['2026-03-02', 'paid', 700], ['2026-03-09', 'open', 1000], ['2026-03-16', null, 1000], ['2026-03-23', null, 1000], ['2026-03-30', null, 1000]],
            array_map(static fn(array $e): array => [$e['date'], $e['state'], $e['minor']], $this->events('2026-03')),
        );
        self::assertSame([null], array_unique(array_column($this->events('2026-02'), 'state')));
        self::assertSame([], $this->events('2025-12'));
    }

    public function testAutomaticPaymentsArePaidAndPausesEndThePayments(): void
    {
        $id = $this->create(['tracking' => 'auto']);
        $this->api->call('POST', "contracts/$id/suspend", ['revision' => 1]);
        self::assertSame(['paid', 'paid'], array_column($this->events('2026-03'), 'state'));
        self::assertSame([], $this->events('2026-04'));
    }

    public function testDeadlinesAndRenewalsRepeatInLaterMonths(): void
    {
        $this->create(['paymentEvery' => self::MONTH, 'renewal' => '2026-04-10', 'renewalEvery' => self::MONTH, 'notice' => ['count' => 2, 'unit' => 'week'], 'cancelBy' => '2026-03-20']);
        self::assertSame(['2026-03-20'], array_column($this->events('2026-03', 'Kündigungsfrist'), 'date'));
        self::assertSame(['2026-04-25'], array_column($this->events('2026-04', 'Kündigungsfrist'), 'date'));
        self::assertSame(['2027-02-10'], array_column($this->events('2027-02', 'Verlängerung'), 'date'));
        self::assertSame([], $this->events('2026-03', 'Verlängerung'));
    }

    public function testTermsAndDecisionsAppearInTheirMonthOnly(): void
    {
        $id = $this->create(['paymentEvery' => self::MONTH]);
        $this->api->call('POST', "contracts/$id/terms", ['revision' => 1, 'from' => '2026-05-31', 'minor' => 1200, 'decision' => '2026-04-01']);
        self::assertSame([['Entscheidungsfrist', '2026-04-01'], ['Zahlung', '2026-04-05']], array_map(static fn(array $e): array => [$e['kind'], $e['date']], $this->events('2026-04')));
        self::assertSame(['2026-05-31'], array_column($this->events('2026-05', 'Tarifänderung'), 'date'));
        self::assertSame([], $this->events('2026-01', 'Tarifänderung'));
    }

    public function testMonthMatchesTheAgendaForUpcomingDates(): void
    {
        $this->create(['payment' => '2026-03-20', 'paymentEvery' => self::MONTH, 'renewal' => '2026-03-31', 'notice' => self::WEEK]);
        $agenda = array_column($this->api->call('GET', 'contracts')['upcoming'], 'key');
        self::assertCount(3, $agenda);
        self::assertSame($agenda, array_column($this->events('2026-03'), 'key'));
    }

    #[DataProvider('invalidMonths')]
    public function testInvalidMonthsAreRejected(string $month): void
    {
        try { $this->events($month); } catch (Throwable $cause) {
            $failure = HttpError::fromException($cause);
            self::assertSame([422, 'agenda.month'], [$failure->status, $failure->key]);
            return;
        }
        self::fail('Anfrage wurde angenommen.');
    }

    public static function invalidMonths(): array { return [['2026-13'], ['2026-00'], ['1969-12'], ['2200-01']]; }
}
