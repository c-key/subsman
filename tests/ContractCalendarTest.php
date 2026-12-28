<?php
declare(strict_types=1);

use PHPUnit\Framework\Attributes\{DataProvider, Group};
use PHPUnit\Framework\TestCase;
use SubsMan\Domain\{Contract, ContractDetails};
use SubsMan\Domain\ValueObject\{Billing, Cycle, CycleUnit, Day, Money, Renewal, Terms};

#[Group('classic')]
final class ContractCalendarTest extends TestCase
{
    /** @return iterable<string, array{string, int, CycleUnit, string, string}> */
    public static function schedules(): iterable
    {
        yield 'due day itself' => ['2026-01-10', 1, CycleUnit::Month, '2026-03-10', '2026-03-10'];
        yield 'short month' => ['2024-01-31', 1, CycleUnit::Month, '2024-02-01', '2024-02-29'];
        yield 'back to the 31st' => ['2024-01-31', 1, CycleUnit::Month, '2024-03-01', '2024-03-31'];
        yield 'leap day yearly' => ['2024-02-29', 1, CycleUnit::Year, '2025-01-01', '2025-02-28'];
        yield 'next leap year' => ['2024-02-29', 4, CycleUnit::Year, '2024-03-01', '2028-02-29'];
        yield 'quarter over year' => ['2025-11-30', 3, CycleUnit::Month, '2025-12-01', '2026-02-28'];
        yield 'two weeks' => ['2026-01-01', 2, CycleUnit::Week, '2026-01-02', '2026-01-15'];
        yield 'thirty days' => ['2026-01-01', 30, CycleUnit::Day, '2026-03-02', '2026-03-02'];
        yield 'before first' => ['2026-05-01', 1, CycleUnit::Month, '2026-01-01', '2026-05-01'];
        yield 'long ago' => ['1990-01-31', 1, CycleUnit::Month, '2026-02-01', '2026-02-28'];
    }

    #[DataProvider('schedules')]
    public function testNextPayment(string $first, int $count, CycleUnit $unit, string $today, string $expected): void
    {
        $billing = new Billing(new Day($first), new Cycle($count, $unit));
        self::assertSame($expected, $this->contract($first, new ContractDetails('X', $billing))->nextPayment(new Day($today))?->value);
    }

    public function testOneOffPaymentIsDueOnce(): void
    {
        $contract = $this->contract('2026-01-01', new ContractDetails('X', new Billing(new Day('2026-02-01'))));
        self::assertSame('2026-02-01', $contract->nextPayment(new Day('2026-02-01'))?->value);
        self::assertNull($contract->nextPayment(new Day('2026-02-02')));
        self::assertNull($contract->yearlyMinor(new Day('2026-02-01')));
    }

    public function testDeadlineFollowsEveryRenewal(): void
    {
        $renewal = new Renewal(new Day('2026-07-01'), new Cycle(1, CycleUnit::Year), new Cycle(3, CycleUnit::Month));
        $contract = $this->contract('2025-07-01', new ContractDetails('X', renewal: $renewal));
        self::assertSame('2026-03-31', $contract->nextDeadline(new Day('2026-03-31'))?->value);
        self::assertSame('2027-03-31', $contract->nextDeadline(new Day('2026-04-01'))?->value);
        self::assertSame('2026-07-01', $contract->nextRenewal(new Day('2026-07-01'))?->value);
        self::assertSame('2027-07-01', $contract->nextRenewal(new Day('2026-07-02'))?->value);
    }

    public function testEnteredDeadlineReplacesOnlyTheFirstDerivedOne(): void
    {
        $renewal = new Renewal(new Day('2026-07-01'), new Cycle(1, CycleUnit::Year), new Cycle(1, CycleUnit::Month), new Day('2026-05-15'));
        self::assertSame('2026-05-15', $renewal->nextDeadline(new Day('2026-05-15'))?->value);
        self::assertSame('2027-05-31', $renewal->nextDeadline(new Day('2026-05-16'))?->value);
    }

    public function testNothingIsPlannedAfterTheEnd(): void
    {
        $contract = $this->contract('2026-01-01', new ContractDetails('X', new Billing(new Day('2026-01-01'), new Cycle(1, CycleUnit::Month)),
            new Renewal(new Day('2026-12-01'), notice: new Cycle(1, CycleUnit::Month)), new Day('2026-03-15')));
        $today = new Day('2026-03-02');
        self::assertNull($contract->nextPayment($today));
        self::assertNull($contract->nextRenewal($today));
        self::assertNull($contract->nextDeadline($today));
        self::assertFalse($contract->hasEnded(new Day('2026-03-15')));
        self::assertTrue($contract->hasEnded(new Day('2026-03-16')));
    }

    public function testPeriodsShowWhichPriceAndScheduleAppliedWhen(): void
    {
        $contract = $this->contract('2026-01-01', new ContractDetails('X', new Billing(new Day('2026-01-01'), new Cycle(1, CycleUnit::Month))));
        $contract->schedule(new Terms(new Day('2026-04-01'), new Money(9000, 'EUR'), 'Jahr', '',
            billing: new Billing(new Day('2026-04-01'), new Cycle(1, CycleUnit::Year))));
        $contract->schedule(new Terms(new Day('2027-04-01'), new Money(9900, 'EUR'), 'Jahr', ''));
        $periods = array_map(static fn($p): array => [$p->terms->from->value, $p->until?->value, $p->billing?->cycle?->unit], $contract->periods());
        self::assertSame([
            ['2026-01-01', '2026-03-31', CycleUnit::Month],
            ['2026-04-01', '2027-03-31', CycleUnit::Year],
            ['2027-04-01', null, CycleUnit::Year],
        ], $periods);
        $due = array_map(static fn($p): array => [$p->due->value, $p->price->minor], iterator_to_array($contract->payments(new Day('2026-02-15'), new Day('2027-12-31')), false));
        self::assertSame([['2026-03-01', 1200], ['2026-04-01', 9000], ['2027-04-01', 9900]], $due);
        self::assertSame(14400, $contract->yearlyMinor(new Day('2026-01-01')));
        self::assertSame(9000, $contract->yearlyMinor(new Day('2026-04-01')));
    }

    private function contract(string $start, ContractDetails $details): Contract
    {
        $day = new Day($start);
        $contract = new Contract(str_repeat('a', 32), $day, $details, $day);
        $contract->schedule(new Terms($day, new Money(1200, 'EUR'), '', ''));
        return $contract;
    }
}
