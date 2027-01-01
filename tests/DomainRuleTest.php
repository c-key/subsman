<?php
declare(strict_types=1);

use PHPUnit\Framework\Attributes\{DataProvider, Group};
use PHPUnit\Framework\TestCase;
use SubsMan\Application\Label\{Label, LabelIcon, LabelKind, Logo};
use SubsMan\Domain\{Contract, ContractDetails, Payment, PaymentStatus};
use SubsMan\Domain\Exception\InvalidValue;
use SubsMan\Domain\ValueObject\{Billing, Cycle, CycleUnit, Day, Labels, LeadDays, Money, Profile, Renewal, Terms};

/** Rules that hold for every entry channel. Each limit is checked with its last accepted and its first rejected value. */
#[Group('classic')]
final class DomainRuleTest extends TestCase
{
    private static function price(int $minor = 1000): Money { return new Money($minor, 'EUR'); }

    private static function terms(string $from, ?Billing $billing = null, int $minor = 1000): Terms
    {
        return new Terms(new Day($from), self::price($minor), '', '', billing: $billing);
    }

    private static function contract(ContractDetails $details, string $start = '2026-01-01'): Contract
    {
        return new Contract(str_repeat('a', 32), new Day($start), $details, new Day($start));
    }

    private static function monthly(string $first): Billing { return new Billing(new Day($first), new Cycle(1, CycleUnit::Month)); }

    /** @param class-string<Throwable> $type */
    private static function rejects(callable $action, string $type = DomainException::class): void
    {
        try { $action(); } catch (Throwable $cause) { self::assertInstanceOf($type, $cause); return; }
        self::fail('Wert wurde angenommen.');
    }

    /** @return iterable<string, array{string, callable(string): mixed, int}> Multibyte characters count once. */
    public static function textLimits(): iterable
    {
        $day = new Day('2026-01-01');
        yield 'contract name' => ['name', static fn(string $s) => new ContractDetails($s), 180];
        yield 'provider' => ['provider', static fn(string $s) => new Terms($day, self::price(), '', '', provider: $s), 80];
        yield 'plan' => ['tier', static fn(string $s) => new Terms($day, self::price(), $s, ''), 160];
        yield 'description' => ['description', static fn(string $s) => new Terms($day, self::price(), '', $s), 4000];
        yield 'category' => ['category', static fn(string $s) => new Labels(category: $s), 80];
        yield 'profile' => ['profile', static fn(string $s) => new Labels(profile: $s), 80];
        yield 'payment method' => ['paymentMethod', static fn(string $s) => new Labels(paymentMethod: $s), 80];
        yield 'tag' => ['tags', static fn(string $s) => new Labels(tags: [$s]), 80];
        yield 'provider with logo' => ['provider', static fn(string $s) => new Logo($s, ''), 80];
        yield 'notes' => ['notes', static fn(string $s) => new Labels(notes: $s), 4000];
        yield 'payment note' => ['note', static fn(string $s) => new Payment('a', $day, PaymentStatus::Paid, self::price(), note: $s), 500];
        yield 'entry' => ['category', static fn(string $s) => new Label(LabelKind::Category, $s), 80];
        yield 'entry with icon' => ['paymentMethod', static fn(string $s) => new LabelIcon(LabelKind::PaymentMethod, $s, ''), 80];
        yield 'profile with appearance' => ['profile', static fn(string $s) => new Profile($s, '#aa0000'), 80];
    }

    /** @param callable(string): mixed $create */
    #[DataProvider('textLimits')]
    public function testTextLimitCountsCharacters(string $field, callable $create, int $limit): void
    {
        $create(str_repeat('ä', $limit));
        try { $create(str_repeat('ä', $limit + 1)); } catch (InvalidValue $invalid) { self::assertSame($field, $invalid->field); return; }
        self::fail('Zu langer Text wurde angenommen.');
    }

    /** @return iterable<string, array{string, callable(): mixed}> */
    public static function invalidValues(): iterable
    {
        $early = new Day('2026-01-01');
        $late = new Day('2026-01-02');
        $month = new Cycle(1, CycleUnit::Month);
        yield 'name of spaces' => ['name', static fn() => new ContractDetails('  ')];
        yield 'negative lead time' => ['leadDays', static fn() => new LeadDays(7, -1)];
        yield 'lead time over a year' => ['leadDays', static fn() => new LeadDays(366, 7)];
        yield 'no lead time' => ['leadDays', static fn() => new LeadDays()];
        yield 'six lead times' => ['leadDays', static fn() => new LeadDays(1, 2, 3, 4, 5, 6)];
        yield 'negative amount' => ['minor', static fn() => self::price(-1)];
        yield 'amount over the limit' => ['minor', static fn() => self::price(Money::LIMIT + 1)];
        yield 'renewal term without date' => ['renewal', static fn() => new Renewal(term: $month)];
        yield 'notice without date' => ['renewal', static fn() => new Renewal(notice: $month)];
        yield 'deadline after the renewal' => ['cancelBy', static fn() => new Renewal($early, cancelBy: $late)];
        yield 'decision after the change' => ['decision', static fn() => new Terms($early, self::price(), '', '', $late)];
        yield 'payment before the change' => ['billingFrom', static fn() => new Terms($late, self::price(), '', '', billing: new Billing($early))];
        yield 'covered period before the payment' => ['coveredUntil', static fn() => new Payment('a', $late, PaymentStatus::Paid, self::price(), coveredUntil: $early)];
        yield 'end before the start' => ['ends', static fn() => self::contract(new ContractDetails('A', ends: $early), $late->value)];
        yield 'payment before the start' => ['payment', static fn() => self::contract(new ContractDetails('A', new Billing($early)), $late->value)];
        yield 'renewal before the start' => ['renewal', static fn() => self::contract(new ContractDetails('A', renewal: new Renewal($early)), $late->value)];
        foreach (['javascript:alert(1)', 'ftp://example.org', 'example.org', 'x https://example.org', 'https://', 'https://example.org/' . str_repeat('a', 1981)] as $link) {
            yield 'link ' . substr($link, 0, 25) => ['link', static fn() => new Labels(link: $link)];
        }
    }

    /** @param callable(): mixed $create */
    #[DataProvider('invalidValues')]
    public function testInvalidValueNamesItsField(string $field, callable $create): void
    {
        try { $create(); } catch (InvalidValue $invalid) { self::assertSame($field, $invalid->field); return; }
        self::fail('Wert wurde angenommen.');
    }

    public function testValuesOnTheLimitAreAccepted(): void
    {
        $day = new Day('2026-01-01');
        self::assertSame([365, 30, 7, 1, 0], new LeadDays(0, 7, 365, 1, 7, 30)->days);
        self::assertSame(0, self::price(0)->minor);
        self::assertSame(Money::LIMIT, self::price(Money::LIMIT)->minor);
        self::assertSame($day, new Renewal($day, cancelBy: $day)->cancelBy);
        self::assertSame($day, new Terms($day, self::price(), '', '', $day, new Billing($day))->decision);
        self::assertSame($day, new Payment('a', $day, PaymentStatus::Paid, self::price(), coveredUntil: $day)->coveredUntil);
        self::assertSame($day, self::contract(new ContractDetails('A', new Billing($day), new Renewal($day), $day))->details->ends);
        foreach (['', 'http://example.org', 'HTTPS://example.org/a?b=c', 'https://example.org/' . str_repeat('a', 1980)] as $link) {
            self::assertSame($link, new Labels(link: $link)->link);
        }
    }

    public function testTagsAreLimitedAndStayOnOneLine(): void
    {
        $tags = array_map(strval(...), range(1, 20));
        self::assertSame($tags, new Labels(tags: $tags)->tags);
        foreach ([[...$tags, '21'], [''], ["a\nb"], ['ok', "a\n"]] as $invalid) {
            self::rejects(static fn() => new Labels(tags: $invalid), InvalidValue::class);
        }
        self::rejects(static fn() => new Logo('', ''), InvalidValue::class);
    }

    /** @return iterable<array{CycleUnit, int}> */
    public static function cycleLimits(): iterable
    {
        yield 'days' => [CycleUnit::Day, 366];
        yield 'weeks' => [CycleUnit::Week, 104];
        yield 'months' => [CycleUnit::Month, 120];
        yield 'years' => [CycleUnit::Year, 10];
    }

    #[DataProvider('cycleLimits')]
    public function testCycleAcceptsOneUpToItsLimit(CycleUnit $unit, int $limit): void
    {
        self::assertSame(1, new Cycle(1, $unit)->count);
        self::assertSame($limit, new Cycle($limit, $unit)->count);
        self::rejects(static fn() => new Cycle(0, $unit), InvalidArgumentException::class);
        self::rejects(static fn() => new Cycle($limit + 1, $unit), InvalidArgumentException::class);
    }

    public function testContractIdConsistsOfHexadecimalCharacters(): void
    {
        $this->expectException(InvalidArgumentException::class);
        new Contract('../' . str_repeat('a', 29), new Day('2026-01-01'), new ContractDetails('A'), new Day('2026-01-01'));
    }

    public function testTermsStayWithinTheContract(): void
    {
        $contract = self::contract(new ContractDetails('A', ends: new Day('2026-06-30')));
        self::rejects(static fn() => $contract->schedule(self::terms('2026-02-01')), InvalidValue::class);
        self::rejects(static fn() => $contract->schedule(self::terms('2025-12-31')), InvalidValue::class);
        $contract->schedule(self::terms('2026-01-01'));
        $contract->schedule(self::terms('2026-06-30'));
        self::rejects(static fn() => $contract->schedule(self::terms('2025-12-31')), InvalidValue::class);
        self::rejects(static fn() => $contract->schedule(self::terms('2026-07-01')), InvalidValue::class);
        self::assertCount(2, $contract->conditions());
    }

    public function testTermsAreOrderedByDateNoMatterWhenTheyWereEntered(): void
    {
        $contract = self::contract(new ContractDetails('A'));
        foreach (['2026-01-01', '2026-05-01', '2026-03-01'] as $from) { $contract->schedule(self::terms($from)); }
        self::assertSame(['2026-01-01', '2026-03-01', '2026-05-01'], array_map(static fn(Terms $t): string => $t->from->value, $contract->conditions()));
        self::assertSame(['2026-02-28', '2026-04-30', null], array_map(static fn($p): ?string => $p->until?->value, $contract->periods()));
    }

    public function testNewEndMustNotCutOffTerms(): void
    {
        $contract = self::contract(new ContractDetails('A'));
        $contract->changeDetails(new ContractDetails('A', ends: new Day('2026-12-31')));
        $contract->schedule(self::terms('2026-01-01'));
        $contract->schedule(self::terms('2026-05-01'));
        $contract->changeDetails(new ContractDetails('B', ends: new Day('2026-05-01')));
        self::rejects(static fn() => $contract->changeDetails(new ContractDetails('C', ends: new Day('2026-04-30'))), InvalidValue::class);
        self::rejects(static fn() => $contract->changeDetails(new ContractDetails('C', new Billing(new Day('2025-12-31')))), InvalidValue::class);
        self::assertSame('B', $contract->details->name);
    }

    public function testTrackingStartChangesOnlyWhenGiven(): void
    {
        $contract = self::contract(new ContractDetails('A'));
        $contract->changeDetails(new ContractDetails('B'), new Day('2026-03-01'));
        self::assertSame('2026-03-01', $contract->trackedFrom->value);
        $contract->changeDetails(new ContractDetails('C'));
        self::assertSame('2026-03-01', $contract->trackedFrom->value);
    }

    public function testPauseNeedsARunningContract(): void
    {
        $contract = self::contract(new ContractDetails('A', ends: new Day('2026-06-30')));
        self::rejects(static fn() => $contract->resume(new Day('2026-02-01')));
        self::rejects(static fn() => $contract->suspend(new Day('2026-07-01')));
        $contract->suspend(new Day('2026-06-30'));
        self::rejects(static fn() => $contract->suspend(new Day('2026-06-30')));
        self::assertSame('2026-06-30', $contract->suspendedOn?->value);
    }

    public function testPauseSkipsPaymentsFromItsFirstDayUntilTheDayBeforeItEnds(): void
    {
        $contract = self::contract(new ContractDetails('A', self::monthly('2026-01-10')));
        $contract->schedule(self::terms('2026-01-01'));
        $contract->suspend(new Day('2026-02-10'));
        $skipped = $contract->resume(new Day('2026-04-10'));
        self::assertSame(['2026-02-10', '2026-03-10'], array_map(static fn($p): string => $p->due->value, $skipped));
        $contract->suspend(new Day('2026-04-10'));
        self::assertCount(1, $contract->resume(new Day('2026-04-11')));
        $contract->suspend(new Day('2026-04-10'));
        self::assertSame([], $contract->resume(new Day('2026-04-10')));
        self::assertSame('2026-04-10', $contract->nextPayment(new Day('2026-04-10'))?->value);
    }

    public function testPaymentsCanStartWithLaterTerms(): void
    {
        $contract = self::contract(new ContractDetails('A'));
        $contract->schedule(self::terms('2026-01-01', minor: 0));
        $contract->schedule(self::terms('2026-04-01', self::monthly('2026-04-15')));
        self::assertSame('2026-04-15', $contract->nextPayment(new Day('2026-01-01'))?->value);
    }

    public function testDailyPaymentCoversOnlyItsDay(): void
    {
        $day = new Day('2026-01-05');
        self::assertSame('2026-01-05', new Billing($day, new Cycle(1, CycleUnit::Day))->coveredUntil($day)?->value);
    }

    /** @return iterable<string, array{int, CycleUnit, int, int}> */
    public static function yearlyCosts(): iterable
    {
        yield 'every 30 days' => [30, CycleUnit::Day, 1000, 12167];
        yield 'every 2 weeks' => [2, CycleUnit::Week, 1000, 26071];
        yield 'every 3 months' => [3, CycleUnit::Month, 1000, 4000];
        yield 'every 2 years' => [2, CycleUnit::Year, 1000, 500];
        yield 'rounded down' => [7, CycleUnit::Month, 1000, 1714];
        yield 'rounded up' => [7, CycleUnit::Month, 100, 171];
        yield 'half a cent' => [2, CycleUnit::Year, 1001, 501];
    }

    #[DataProvider('yearlyCosts')]
    public function testYearlyCostIsRoundedToTheNearestCent(int $count, CycleUnit $unit, int $minor, int $expected): void
    {
        $contract = self::contract(new ContractDetails('A', new Billing(new Day('2026-01-01'), new Cycle($count, $unit))));
        $contract->schedule(self::terms('2026-01-01', minor: $minor));
        self::assertSame($expected, $contract->yearlyMinor(new Day('2026-01-01')));
    }

    /** The first bytes of a PNG file, they hold its size. The padding brings the address to the given length. */
    private static function image(int $width, int $height, int $length = 0): string
    {
        $address = 'data:image/png;base64,' . base64_encode("\x89PNG\r\n\x1a\n" . pack('N', 13) . 'IHDR' . pack('NN', $width, $height) . "\x08\x06\0\0\0" . str_repeat("\0", 16));
        return str_pad(rtrim($address, '='), $length, 'A');
    }

    public function testProfileImageMayTake24000Characters(): void
    {
        self::assertNotSame('', new Profile('A', '#aa0000', self::image(1, 1, 24_000))->image);
        self::rejects(static fn() => new Profile('A', '#aa0000', self::image(1, 1, 24_001)), InvalidValue::class);
    }

    public function testProfileImageMayHave256PixelsPerSide(): void
    {
        self::assertNotSame('', new Profile('A', '#aa0000', self::image(256, 256))->image);
        self::rejects(static fn() => new Profile('A', '#aa0000', self::image(257, 1)), InvalidValue::class);
        self::rejects(static fn() => new Profile('A', '#aa0000', self::image(1, 257)), InvalidValue::class);
    }
}
