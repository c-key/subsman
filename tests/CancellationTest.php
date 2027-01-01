<?php
declare(strict_types=1);

use PHPUnit\Framework\Attributes\{DataProvider, Group};
use PHPUnit\Framework\TestCase;
use SubsMan\Domain\ValueObject\Day;
use SubsMan\Infrastructure\Sqlite;
use SubsMan\Presentation\Http\HttpError;
use SubsMan\Tests\Api;

/** From the letter to the provider to the confirmed end of the contract. */
#[Group('classic')]
final class CancellationTest extends TestCase
{
    private const array MONTH = ['count' => 1, 'unit' => 'month'];
    private const array YEAR = ['count' => 1, 'unit' => 'year'];
    private Sqlite $store;
    private Api $api;
    private string $id;

    protected function setUp(): void
    {
        $this->store = new Sqlite(':memory:');
        $this->api = new Api($this->store, new Day('2026-03-15'));
        $this->id = $this->api->create([
            'name' => 'Mobil', 'start' => '2025-06-01', 'payment' => '2025-06-10', 'paymentEvery' => self::MONTH, 'trackedFrom' => '2026-03-15', 'minor' => 999,
            'renewal' => '2026-06-01', 'renewalEvery' => self::YEAR, 'notice' => self::MONTH,
        ]);
    }

    private function cancel(array $data, int $revision = 1): void { $this->api->call('PUT', "contracts/$this->id/cancellation", $data + ['revision' => $revision]); }

    private function contract(): array { return $this->api->call('GET', 'contracts/' . $this->id); }

    /** @return array{int, string, ?string} */
    private function failure(callable $action): array
    {
        try { $action(); } catch (Throwable $cause) { $error = HttpError::fromException($cause); return [$error->status, $error->key, $error->field]; }
        self::fail('Anfrage wurde angenommen.');
    }

    public function testSentCancellationSettlesTheDeadlineButNotTheRenewal(): void
    {
        self::assertSame([null, '2026-05-31', '2026-04-30'], [$this->contract()['cancellation'], $this->contract()['earliestEnd'], $this->contract()['nextDeadline']]);
        // An end without a confirmation is only a wish.
        $this->cancel(['sentOn' => '2026-03-15', 'ends' => '2026-05-31']);
        $contract = $this->contract();
        self::assertSame(['sentOn' => '2026-03-15', 'confirmedOn' => null], $contract['cancellation']);
        self::assertSame([null, null, '2026-06-01', 2], [$contract['ends'], $contract['nextDeadline'], $contract['nextRenewal'], $contract['revision']]);
        $overview = $this->api->call('GET', 'contracts');
        self::assertSame('sent', $overview['contracts'][0]['cancellation']);
        self::assertSame(['Zahlung', 'Verlängerung'], array_column($overview['upcoming'], 'kind'));
    }

    public function testConfirmationEndsTheContract(): void
    {
        $this->cancel(['sentOn' => '2026-03-01', 'confirmedOn' => '2026-03-15', 'ends' => '2026-05-31']);
        $contract = $this->contract();
        self::assertSame(['sentOn' => '2026-03-01', 'confirmedOn' => '2026-03-15'], $contract['cancellation']);
        self::assertSame(['2026-05-31', '2026-05-31', null, 'active'], [$contract['ends'], $contract['terms'][0]['until'], $contract['nextRenewal'], $contract['state']]);
        self::assertSame('confirmed', $this->api->call('GET', 'contracts')['contracts'][0]['cancellation']);
        self::assertSame(['2026-04-10', '2026-05-10'], array_column($this->store->views->calendar(new Day('2026-03-15')), 'date'));
        // Every other detail stays as it was.
        self::assertSame(['Mobil', self::MONTH, self::YEAR, [14], true, 'manual'], [$contract['name'], $contract['paymentEvery'], $contract['renewalEvery'], $contract['leadDays'], $contract['reminders'], $contract['tracking']]);
        $this->api->today = new Day('2026-06-01');
        self::assertSame('ended', $this->contract()['state']);
    }

    public function testMissedDeadlineLeadsToTheNextTerm(): void
    {
        $this->api->today = new Day('2026-04-30');
        self::assertSame('2026-05-31', $this->contract()['earliestEnd']);
        $this->api->today = new Day('2026-05-01');
        self::assertSame('2027-05-31', $this->contract()['earliestEnd']);
        // The day of the cancellation counts, not the day of the confirmation.
        $this->cancel(['sentOn' => '2026-04-30']);
        self::assertSame('2026-05-31', $this->contract()['earliestEnd']);
    }

    public function testEndIsUnknownWithoutNoticePeriod(): void
    {
        $this->id = $this->api->create(['name' => 'A', 'start' => '2026-01-01', 'minor' => 1, 'renewal' => '2027-01-01']);
        self::assertNull($this->contract()['earliestEnd']);
        $this->id = $this->api->create(['name' => 'B', 'start' => '2026-01-01', 'minor' => 1, 'cancelBy' => '2026-05-01']);
        self::assertSame([null, '2026-05-01'], [$this->contract()['earliestEnd'], $this->contract()['nextDeadline']]);
        $this->id = $this->api->create(['name' => 'C', 'start' => '2026-01-01', 'minor' => 1, 'cancelBy' => '2026-05-01', 'renewal' => '2026-07-01']);
        self::assertSame('2026-06-30', $this->contract()['earliestEnd']);
    }

    public function testDeadlinesBeforeTheCancellationStayInTheCalendar(): void
    {
        $this->api->call('PUT', 'contracts/' . $this->id, ['name' => 'Mobil', 'renewal' => '2026-06-01', 'renewalEvery' => self::MONTH, 'notice' => self::MONTH, 'revision' => 1]);
        $this->api->today = new Day('2026-06-30');
        $this->cancel(['sentOn' => '2026-05-31'], 2);
        $deadlines = fn(string $month): array => array_column(array_filter($this->api->call('GET', "agenda/$month")['events'], static fn(array $e): bool => $e['kind'] === 'Kündigungsfrist'), 'date');
        self::assertSame(['2026-04-30'], $deadlines('2026-04'));
        self::assertSame([], $deadlines('2026-05'));
        self::assertSame([], $deadlines('2026-06'));
    }

    public function testWithdrawnCancellationKeepsTheEnd(): void
    {
        $this->cancel(['sentOn' => '2026-03-01', 'confirmedOn' => '2026-03-02', 'ends' => '2027-05-31']);
        $this->api->call('DELETE', "contracts/$this->id/cancellation", ['revision' => 2]);
        $contract = $this->contract();
        self::assertSame([null, '2027-05-31', '2026-04-30'], [$contract['cancellation'], $contract['ends'], $contract['nextDeadline']]);
        self::assertSame([409, 'contract.terms_conflict', null], $this->failure(fn() => $this->api->call('DELETE', "contracts/$this->id/cancellation", ['revision' => 3])));
    }

    public function testOtherChangesKeepTheCancellation(): void
    {
        $this->cancel(['sentOn' => '2026-03-01', 'confirmedOn' => '2026-03-02', 'ends' => '2026-05-31']);
        $this->api->call('POST', "contracts/$this->id/suspend", ['revision' => 2]);
        $this->api->call('PUT', 'contracts/' . $this->id, ['name' => 'Neu', 'ends' => '2026-05-31', 'revision' => 3]);
        self::assertSame(['Neu', '2026-03-01', '2026-03-02'], [$this->contract()['name'], ...array_values($this->contract()['cancellation'])]);
    }

    /** @return iterable<string, array{string, array<string, string>}> */
    public static function invalid(): iterable
    {
        yield 'no day' => ['sentOn', []];
        yield 'sent tomorrow' => ['sentOn', ['sentOn' => '2026-03-16']];
        yield 'confirmed tomorrow' => ['confirmedOn', ['sentOn' => '2026-03-15', 'confirmedOn' => '2026-03-16', 'ends' => '2026-05-31']];
        yield 'confirmed before it was sent' => ['confirmedOn', ['sentOn' => '2026-03-10', 'confirmedOn' => '2026-03-09', 'ends' => '2026-05-31']];
        yield 'confirmed without an end' => ['ends', ['sentOn' => '2026-03-10', 'confirmedOn' => '2026-03-10']];
        yield 'end before the start' => ['ends', ['sentOn' => '2026-03-10', 'confirmedOn' => '2026-03-10', 'ends' => '2025-05-31']];
    }

    /** @param array<string, string> $data */
    #[DataProvider('invalid')]
    public function testInvalidCancellationChangesNothing(string $field, array $data): void
    {
        self::assertSame([422, 'contract.invalid', $field], $this->failure(fn() => $this->cancel($data)));
        self::assertSame([null, null, 1], [$this->contract()['cancellation'], $this->contract()['ends'], $this->contract()['revision']]);
    }

    public function testPlannedChangeAfterTheConfirmedEndMustBeWithdrawnFirst(): void
    {
        $this->api->call('POST', "contracts/$this->id/terms", ['revision' => 1, 'from' => '2026-07-01', 'minor' => 1]);
        self::assertSame([422, 'contract.invalid', 'ends'], $this->failure(fn() => $this->cancel(['sentOn' => '2026-03-10', 'confirmedOn' => '2026-03-10', 'ends' => '2026-05-31'], 2)));
        self::assertNull($this->contract()['cancellation']);
    }

    public function testStaleRevisionIsRejected(): void
    {
        $this->cancel(['sentOn' => '2026-03-10']);
        self::assertSame([409, 'contract.stale', null], $this->failure(fn() => $this->cancel(['sentOn' => '2026-03-11'])));
        self::assertSame([409, 'contract.stale', null], $this->failure(fn() => $this->api->call('DELETE', "contracts/$this->id/cancellation", ['revision' => 1])));
    }

    public function testSenderOfLettersIsKeptForTheAccount(): void
    {
        self::assertSame('', $this->api->call('GET', 'contracts')['sender']);
        $this->api->call('PUT', 'preferences', ['sender' => "Anna Muster\nWeg 1"]);
        self::assertSame("Anna Muster\nWeg 1", $this->api->call('GET', 'contracts')['sender']);
        $this->api->call('PUT', 'preferences', ['sender' => str_repeat('ä', 500)]);
        self::assertSame([422, 'contract.invalid', 'sender'], $this->failure(fn() => $this->api->call('PUT', 'preferences', ['sender' => str_repeat('ä', 501)])));
        $this->api->call('PUT', 'preferences', ['sender' => '']);
        self::assertSame('', $this->api->call('GET', 'contracts')['sender']);
    }
}
