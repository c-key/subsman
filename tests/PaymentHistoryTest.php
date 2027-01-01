<?php
declare(strict_types=1);

use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\TestCase;
use SubsMan\Application\Dto\Reminder;
use SubsMan\Application\Exception\{Conflict, NotFound};
use SubsMan\Domain\Exception\InvalidValue;
use SubsMan\Domain\ValueObject\Day;
use SubsMan\Infrastructure\Sqlite;
use SubsMan\Tests\Api;

#[Group('classic')]
final class PaymentHistoryTest extends TestCase
{
    private const MONTHLY = ['name'=>'Musik', 'start'=>'2026-01-01', 'payment'=>'2026-01-01', 'paymentEvery'=>['count'=>1, 'unit'=>'month'], 'minor'=>999];
    private Sqlite $store;
    private Api $api;

    protected function setUp(): void
    {
        $this->store = new Sqlite(':memory:');
        $this->api = new Api($this->store, new Day('2026-03-10'));
    }

    private function create(array $data = []): string { return 'contracts/' . $this->api->create($data + self::MONTHLY); }
    private function due(string $path, string $list = 'open'): array { return array_column($this->api->call('GET', $path)[$list], 'due'); }

    public function testOnlyPaymentsSinceTrackingAreOpen(): void
    {
        self::assertSame([], $this->due($this->create()));
        $path = $this->create(['trackedFrom'=>'2026-02-01']);
        self::assertSame(['2026-02-01', '2026-03-01'], $this->due($path));
        $this->api->today = new Day('2026-04-01');
        self::assertSame(['2026-02-01', '2026-03-01', '2026-04-01'], $this->due($path));
    }

    public function testPaymentKeepsAmountAndPeriodWhenTermsAreCorrectedLater(): void
    {
        $path = $this->create(['trackedFrom'=>'2026-02-01', 'tier'=>'Basis']);
        $this->api->call('PUT', $path . '/payments', ['revision'=>1, 'due'=>'2026-02-01']);
        $this->api->call('PUT', $path . '/payments', ['revision'=>2, 'due'=>'2026-03-01', 'minor'=>500, 'paidOn'=>'2026-03-05', 'note'=>'Gutschein']);
        $this->api->call('PUT', $path . '/terms', ['revision'=>3, 'from'=>'2026-01-01', 'minor'=>1500]);
        $contract = $this->api->call('GET', $path);
        self::assertSame([], $contract['open']);
        self::assertSame([
            ['due'=>'2026-03-01', 'coveredUntil'=>'2026-03-31', 'minor'=>500, 'currency'=>'EUR', 'tier'=>'Basis', 'status'=>'paid', 'paidOn'=>'2026-03-05', 'note'=>'Gutschein', 'automatic'=>false],
            ['due'=>'2026-02-01', 'coveredUntil'=>'2026-02-28', 'minor'=>999, 'currency'=>'EUR', 'tier'=>'Basis', 'status'=>'paid', 'paidOn'=>'2026-02-01', 'note'=>'', 'automatic'=>false],
        ], $contract['payments']);
    }

    public function testOpenPaymentsStayAListWhenOneInTheMiddleIsRecorded(): void
    {
        $path = $this->create(['trackedFrom'=>'2026-01-01']);
        $this->api->call('PUT', $path . '/payments', ['revision'=>1, 'due'=>'2026-02-01']);
        $open = $this->api->call('GET', $path)['open'];
        self::assertSame(['2026-01-01', '2026-03-01'], array_column($open, 'due'));
        self::assertTrue(array_is_list($open));
    }

    public function testReopenedPaymentIsOpenAgain(): void
    {
        $path = $this->create(['trackedFrom'=>'2026-03-01']);
        $this->api->call('PUT', $path . '/payments', ['revision'=>1, 'due'=>'2026-03-01', 'status'=>'skipped']);
        self::assertSame([], $this->due($path));
        $this->api->call('DELETE', $path . '/payments', ['revision'=>2, 'due'=>'2026-03-01']);
        self::assertSame(['2026-03-01'], $this->due($path));
    }

    public function testOnlyRealDueDatesUpToTodayCanBePaid(): void
    {
        $path = $this->create();
        foreach (['2026-03-02', '2026-04-01'] as $due) {
            try {
                $this->api->call('PUT', $path . '/payments', ['revision'=>1, 'due'=>$due]);
                self::fail('Zahlung angenommen: ' . $due);
            } catch (InvalidValue $error) { self::assertSame('due', $error->field); }
        }
        $this->expectException(Conflict::class);
        $this->api->call('PUT', $path . '/payments', ['revision'=>9, 'due'=>'2026-03-01']);
    }

    public function testAutomaticPaymentsAreKeptWhenTheScheduleChanges(): void
    {
        $path = $this->create(['trackedFrom'=>'2026-01-01', 'tracking'=>'auto']);
        $automatic = ['2026-03-01', '2026-02-01', '2026-01-01'];
        self::assertSame($automatic, $this->due($path, 'payments'));
        self::assertSame([true, true, true], array_column($this->api->call('GET', $path)['payments'], 'automatic'));
        self::assertSame([], $this->due($path));
        $this->api->call('PUT', $path, ['revision'=>1, 'tracking'=>'manual', 'payment'=>'2026-01-15'] + self::MONTHLY);
        self::assertSame($automatic, $this->due($path, 'payments'));
        self::assertSame(['2026-01-15', '2026-02-15'], $this->due($path));
    }

    public function testAutomaticPaymentsAreKeptWhenOnlyTheTrackingChanges(): void
    {
        $path = $this->create(['trackedFrom'=>'2026-01-01', 'tracking'=>'auto']);
        $this->api->call('PUT', $path, ['revision'=>1, 'tracking'=>'manual'] + self::MONTHLY);
        self::assertSame(['2026-03-01', '2026-02-01', '2026-01-01'], $this->due($path, 'payments'));
        self::assertSame([], $this->due($path));
    }

    public function testAutomaticPaymentsAreKeptWhenOnlyTheScheduleChanges(): void
    {
        $path = $this->create(['trackedFrom'=>'2026-01-01', 'tracking'=>'auto']);
        $this->api->call('PUT', $path, ['revision'=>1, 'tracking'=>'auto', 'payment'=>'2026-01-15'] + self::MONTHLY);
        $due = $this->due($path, 'payments');
        self::assertSame(['2026-01-01', '2026-02-01', '2026-03-01'], array_values(array_intersect(['2026-01-01', '2026-02-01', '2026-03-01'], $due)));
    }

    public function testRenamingStoresNoAutomaticPayments(): void
    {
        $path = $this->create(['trackedFrom'=>'2026-01-01', 'tracking'=>'auto']);
        $this->api->call('PUT', $path, ['revision'=>1, 'tracking'=>'auto', 'name'=>'Radio'] + self::MONTHLY);
        self::assertSame([], $this->store->payments->all());
        self::assertSame(['2026-03-01', '2026-02-01', '2026-01-01'], $this->due($path, 'payments'));
    }

    public function testEnteredPeriodReplacesTheCalculatedOne(): void
    {
        $path = $this->create(['trackedFrom'=>'2026-03-01']);
        $this->api->call('PUT', $path . '/payments', ['revision'=>1, 'due'=>'2026-03-01', 'coveredUntil'=>'2026-04-15']);
        self::assertSame(['2026-04-15'], array_column($this->api->call('GET', $path)['payments'], 'coveredUntil'));
    }

    public function testPauseStopsPaymentsAndResumeRecordsThemAsSkipped(): void
    {
        $path = $this->create(['trackedFrom'=>'2026-03-01']);
        $this->api->call('POST', $path . '/suspend', ['revision'=>1]);
        $card = fn(): array => $this->api->call('GET', 'contracts')['contracts'][0];
        self::assertSame(['suspended', null, null], [$card()['state'], $card()['nextPayment'], $card()['yearlyMinor']]);
        self::assertSame(['2026-03-01'], $this->due($path));
        $this->api->today = new Day('2026-05-20');
        self::assertSame(['2026-03-01'], $this->due($path));
        $this->api->call('POST', $path . '/resume', ['revision'=>2]);
        self::assertSame(['active', '2026-06-01'], [$card()['state'], $card()['nextPayment']]);
        self::assertSame(['skipped', 'skipped'], array_column($this->api->call('GET', $path)['payments'], 'status'));
        self::assertSame(['2026-03-01'], $this->due($path));
    }

    public function testResumeDoesNotOverwriteRecordedPayment(): void
    {
        $this->api->today = new Day('2026-03-01');
        $path = $this->create();
        $this->api->call('PUT', $path . '/payments', ['revision'=>1, 'due'=>'2026-03-01']);
        $this->api->call('POST', $path . '/suspend', ['revision'=>2]);
        $this->api->today = new Day('2026-03-20');
        $this->api->call('POST', $path . '/resume', ['revision'=>3]);
        self::assertSame(['paid'], array_column($this->api->call('GET', $path)['payments'], 'status'));
    }

    public function testDeletingRemovesOnlyThisContractWithItsHistory(): void
    {
        $path = $this->create(['trackedFrom'=>'2026-03-01']);
        $other = $this->create(['name'=>'Video']);
        $id = substr($path, 10);
        $this->store->reminders->markSent(new Reminder($id . ':Zahlung:2026-03-01:', 'A', 'Zahlung', new Day('2026-03-01'), 14));
        $this->store->reminders->markSent(new Reminder(substr($other, 10) . ':Zahlung:2026-03-01:', 'B', 'Zahlung', new Day('2026-03-01'), 14));
        $this->api->call('PUT', $path . '/payments', ['revision'=>1, 'due'=>'2026-03-01']);
        try { $this->api->call('DELETE', $path, ['revision'=>1]); self::fail(); } catch (Conflict) {}
        $this->api->call('DELETE', $path, ['revision'=>2]);
        self::assertSame(['Video'], array_column($this->api->call('GET', 'contracts')['contracts'], 'name'));
        self::assertSame([], $this->store->payments->all());
        self::assertSame(1, (int)$this->store->db->query('SELECT COUNT(*) FROM deliveries')->fetchColumn());
        $this->expectException(NotFound::class);
        $this->api->call('GET', $path);
    }

    public function testDisabledRemindersStayVisibleButAreNotSent(): void
    {
        $this->create(['reminders'=>false]);
        self::assertSame([null], array_column($this->api->call('GET', 'contracts')['upcoming'], 'lead'));
        self::assertSame([], [...$this->store->reminders->reminders($this->api->today)]);
    }
}
