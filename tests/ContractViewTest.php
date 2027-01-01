<?php
declare(strict_types=1);

use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\TestCase;
use SubsMan\Domain\ValueObject\Day;
use SubsMan\Infrastructure\Sqlite;
use SubsMan\Tests\Api;

/** What the overview shows about a contract, and the order of upcoming dates. */
#[Group('classic')]
final class ContractViewTest extends TestCase
{
    private const array MONTH = ['count' => 1, 'unit' => 'month'];
    private const array YEAR = ['count' => 1, 'unit' => 'year'];
    private Sqlite $store;
    private Api $api;

    protected function setUp(): void
    {
        $this->store = new Sqlite(':memory:');
        $this->api = new Api($this->store, new Day('2026-03-15'));
    }

    /** @return array<string, array<string, mixed>> cards by name */
    private function cards(): array { return array_column($this->api->call('GET', 'contracts')['contracts'], null, 'name'); }

    public function testCardHoldsAllValuesOfARunningContract(): void
    {
        $id = $this->api->create([
            'name' => 'Strom', 'start' => '2026-01-01', 'ends' => '2028-12-31', 'payment' => '2026-02-10', 'paymentEvery' => self::MONTH, 'trackedFrom' => '2026-02-01',
            'minor' => 4550, 'currency' => 'CHF', 'tier' => 'Basis', 'provider' => 'Stadtwerke', 'category' => 'Wohnen', 'profile' => 'Anna', 'paymentMethod' => 'Lastschrift', 'color' => '#aa0000', 'tags' => ['Haus', 'auto'],
            'renewal' => '2027-01-01', 'renewalEvery' => self::YEAR, 'notice' => self::MONTH,
        ]);
        self::assertEquals([
            'id' => $id, 'revision' => 1, 'name' => 'Strom', 'state' => 'active', 'category' => 'Wohnen', 'profile' => 'Anna', 'paymentMethod' => 'Lastschrift', 'color' => '#aa0000', 'tags' => ['auto', 'Haus'],
            'start' => '2026-01-01', 'ends' => '2028-12-31', 'cancellation' => null, 'minor' => 4550, 'currency' => 'CHF', 'tier' => 'Basis', 'provider' => 'Stadtwerke', 'paymentEvery' => self::MONTH,
            'nextPayment' => '2026-04-10', 'nextDeadline' => '2026-11-30', 'nextRenewal' => '2027-01-01', 'yearlyMinor' => 54600,
            'open' => [['due' => '2026-02-10', 'minor' => 4550, 'currency' => 'CHF'], ['due' => '2026-03-10', 'minor' => 4550, 'currency' => 'CHF']],
        ], $this->cards()['Strom']);
    }

    public function testCardShowsTheStateAndThePriceThatFitsIt(): void
    {
        $regular = ['payment' => null, 'minor' => 100, 'provider' => 'P'];
        $this->api->create(['name' => 'later', 'start' => '2026-03-16'] + $regular);
        $this->api->create(['name' => 'today', 'start' => '2026-03-15', 'ends' => '2026-03-15'] + $regular);
        $this->api->create(['name' => 'over', 'start' => '2026-01-01', 'ends' => '2026-03-14'] + $regular);
        $paused = $this->api->create(['name' => 'paused', 'start' => '2026-01-01'] + $regular);
        $this->api->call('POST', "contracts/$paused/suspend", ['revision' => 1]);
        $cards = $this->cards();
        self::assertEquals(['later' => 'upcoming', 'today' => 'active', 'over' => 'ended', 'paused' => 'suspended'], array_column($cards, 'state', 'name'));
        // A contract that has not begun shows its first price, an ended one shows none.
        self::assertSame([100, 'EUR', '', 'P'], array_values(array_intersect_key($cards['later'], array_flip(['minor', 'currency', 'tier', 'provider']))));
        self::assertSame([null, null, null, '', null], [$cards['over']['minor'], $cards['over']['currency'], $cards['over']['tier'], $cards['over']['provider'], $cards['over']['paymentEvery']]);
    }

    public function testRecordedPaymentIsNoLongerOpenOnTheCard(): void
    {
        $id = $this->api->create(['name' => 'A', 'start' => '2026-01-01', 'payment' => '2026-02-10', 'paymentEvery' => self::MONTH, 'trackedFrom' => '2026-02-01', 'minor' => 1]);
        $this->api->call('PUT', "contracts/$id/payments", ['revision' => 1, 'due' => '2026-02-10']);
        self::assertSame(['2026-03-10'], array_column($this->cards()['A']['open'], 'due'));
    }

    public function testUpcomingContractShowsItsFirstTermsNotThePlannedOnes(): void
    {
        $id = $this->api->create(['name' => 'A', 'start' => '2026-04-01', 'minor' => 100]);
        $this->api->call('POST', "contracts/$id/terms", ['revision' => 1, 'from' => '2026-05-01', 'minor' => 200, 'currency' => 'EUR']);
        self::assertSame(100, $this->cards()['A']['minor']);
    }

    public function testDatesAreOrderedByDayAndNameTheirReminder(): void
    {
        $first = $this->api->create(['name' => 'A', 'start' => '2026-01-01', 'payment' => '2026-04-20', 'renewal' => '2026-04-10', 'minor' => 1, 'leadDays' => [3, 30]]);
        $second = $this->api->create(['name' => 'B', 'start' => '2026-01-01', 'payment' => '2026-04-15', 'minor' => 1, 'reminders' => false]);
        self::assertSame([
            ['id' => $first, 'name' => 'A', 'kind' => 'Verlängerung', 'date' => '2026-04-10', 'lead' => 30, 'key' => "$first:Verlängerung:2026-04-10:"],
            ['id' => $second, 'name' => 'B', 'kind' => 'Zahlung', 'date' => '2026-04-15', 'lead' => null, 'key' => "$second:Zahlung:2026-04-15:"],
            ['id' => $first, 'name' => 'A', 'kind' => 'Zahlung', 'date' => '2026-04-20', 'lead' => null, 'key' => "$first:Zahlung:2026-04-20:"],
        ], $this->store->views->agenda(new Day('2026-03-15')));
    }

    public function testCalendarOrdersPaymentsAndOtherDatesTogether(): void
    {
        $first = $this->api->create(['name' => 'A', 'start' => '2026-01-01', 'payment' => '2026-06-20', 'renewal' => '2026-05-10', 'minor' => 1]);
        $second = $this->api->create(['name' => 'B', 'start' => '2026-01-01', 'payment' => '2026-04-15', 'minor' => 1]);
        self::assertSame([
            ['name' => 'B', 'kind' => 'Zahlung', 'date' => '2026-04-15', 'key' => "$second:Zahlung:2026-04-15:"],
            ['name' => 'A', 'kind' => 'Verlängerung', 'date' => '2026-05-10', 'key' => "$first:Verlängerung:2026-05-10:"],
            ['name' => 'A', 'kind' => 'Zahlung', 'date' => '2026-06-20', 'key' => "$first:Zahlung:2026-06-20:"],
        ], $this->store->views->calendar(new Day('2026-03-15')));
    }

    public function testMonthNamesContractPriceAndCurrency(): void
    {
        $id = $this->api->create(['name' => 'A', 'start' => '2026-01-01', 'payment' => '2026-04-20', 'minor' => 300, 'currency' => 'USD']);
        self::assertSame(
            [['id' => $id, 'name' => 'A', 'kind' => 'Zahlung', 'date' => '2026-04-20', 'key' => "$id:Zahlung:2026-04-20:", 'state' => null, 'minor' => 300, 'currency' => 'USD']],
            $this->api->call('GET', 'agenda/2026-04')['events'],
        );
    }

    public function testDailyRenewalsAppearOnEveryDay(): void
    {
        $this->api->create(['name' => 'A', 'start' => '2026-04-01', 'minor' => 0, 'renewal' => '2026-04-01', 'renewalEvery' => ['count' => 1, 'unit' => 'day']]);
        self::assertCount(30, $this->api->call('GET', 'agenda/2026-04')['events']);
    }

    public function testRemindersComeTwoWeeksAheadUnlessChosenOtherwise(): void
    {
        $this->api->create(['name' => 'A', 'start' => '2026-01-01', 'payment' => '2026-04-15', 'minor' => 1]);
        foreach (['2026-03-31' => null, '2026-04-01' => 14, '2026-04-15' => 14] as $today => $lead) {
            self::assertSame([$lead], array_column($this->store->views->agenda(new Day($today)), 'lead'));
        }
    }

    public function testStatisticsNameTheContractAndAddUpTheTrend(): void
    {
        $data = ['start' => '2026-03-31', 'payment' => '2026-03-31', 'paymentEvery' => self::MONTH, 'trackedFrom' => '2026-03-31'];
        $first = $this->api->create(['name' => 'A', 'minor' => 100] + $data);
        $second = $this->api->create(['name' => 'B', 'minor' => 200] + $data);
        $result = $this->api->call('GET', 'statistics/2026-03/2026-03');
        self::assertEqualsCanonicalizing([
            ['id' => $first, 'day' => '2026-03-31', 'currency' => 'EUR', 'minor' => 100],
            ['id' => $second, 'day' => '2026-03-31', 'currency' => 'EUR', 'minor' => 200],
        ], $result['payments']);
        // The last day of the month counts, so a contract that begins on it is included.
        self::assertSame([['day' => '2026-03-31', 'currency' => 'EUR', 'yearlyMinor' => 3600]], $result['trend']);
    }

    public function testRecordedPaymentsOutsideTheRangeDoNotCount(): void
    {
        $id = $this->api->create(['name' => 'A', 'start' => '2026-01-01', 'payment' => '2026-01-10', 'paymentEvery' => self::MONTH, 'trackedFrom' => '2026-01-01', 'minor' => 100]);
        foreach (['2026-01-10', '2026-02-10', '2026-03-10'] as $index => $due) {
            $this->api->call('PUT', "contracts/$id/payments", ['revision' => $index + 1, 'due' => $due, 'minor' => 700, 'currency' => 'EUR', 'status' => 'paid', 'paidOn' => $due]);
        }
        self::assertSame(['2026-02-10' => 700], array_column($this->api->call('GET', 'statistics/2026-02/2026-02')['payments'], 'minor', 'day'));
    }
}
