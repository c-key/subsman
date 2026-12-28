<?php
declare(strict_types=1);

use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\TestCase;
use SubsMan\Application\Contract\WithdrawTermsChange\{WithdrawTermsChangeCommand, WithdrawTermsChangeHandler};
use SubsMan\Application\Dto\Reminder;
use SubsMan\Application\Exception\Conflict;
use SubsMan\Application\Port\ReminderSender;
use SubsMan\Application\UseCase\SendReminders;
use SubsMan\Domain\ValueObject\Day;
use SubsMan\Infrastructure\Sqlite;
use SubsMan\Tests\Api;

#[Group('classic')]
final class ContractWorkflowTest extends TestCase
{
    private Sqlite $store;
    private Api $api;
    private string $id;

    protected function setUp(): void
    {
        $this->store = new Sqlite(':memory:');
        $this->api = new Api($this->store, new Day('2024-01-01'));
        $this->id = $this->api->create(['name'=>'Internet','start'=>'2024-01-01','payment'=>'2024-01-31','paymentEvery'=>['count'=>1,'unit'=>'month'],'minor'=>999,'cancelBy'=>'2024-03-15','renewal'=>'2024-04-01']);
    }

    public function testTermsHistoryAndMonthEndSchedule(): void
    {
        $this->api->call('POST', "contracts/$this->id/terms", ['revision'=>1,'from'=>'2024-04-01','minor'=>1299,'decision'=>'2024-03-20']);
        $contract = $this->store->contracts->get($this->id);
        self::assertNotNull($contract);
        self::assertSame(999, $contract->periodOn(new Day('2024-03-31'))?->terms->price->minor);
        self::assertSame(1299, $contract->periodOn(new Day('2024-04-01'))?->terms->price->minor);
        self::assertSame(999, $this->store->views->overview(new Day('2024-03-31'))[0]['minor']);
        self::assertSame('2024-02-29', $contract->nextPayment(new Day('2024-02-01'))?->value);
        self::assertSame('2024-03-31', $contract->nextPayment(new Day('2024-03-01'))?->value);
    }

    public function testStoresAreSeparatedAndStaleWritesRejected(): void
    {
        $second = new Sqlite(':memory:');
        self::assertNull($second->contracts->get($this->id));
        self::assertSame([], $second->views->overview(new Day('2024-03-15')));
        $stale = $this->store->contracts->get($this->id);
        self::assertNotNull($stale);
        $this->api->call('POST', "contracts/$this->id/terms", ['revision'=>1,'from'=>'2024-04-01','minor'=>1499]);
        $this->expectException(Conflict::class);
        $this->store->contracts->save($stale);
    }

    public function testAgendaDoesNotDuplicatePaymentsAndKeepsBothDecisions(): void
    {
        foreach ([1=>'2024-04-01', 2=>'2024-05-01'] as $revision=>$from) {
            $this->api->call('POST', "contracts/$this->id/terms", compact('revision','from') + ['minor'=>1499,'decision'=>'2024-03-20']);
        }
        $events = $this->store->views->agenda(new Day('2024-03-10'));
        $counts = array_count_values(array_column($events, 'kind'));
        self::assertSame(1, $counts['Zahlung']);
        self::assertSame(1, $counts['Kündigungsfrist']);
        self::assertSame(1, $counts['Verlängerung']);
        self::assertSame(2, $counts['Tarifänderung']);
        self::assertSame(2, $counts['Entscheidungsfrist']);
        self::assertCount(7, array_unique(array_column($events,'key')));
        self::assertSame($this->id . ':Kündigungsfrist:2024-03-15:', $events[0]['key']);
    }

    public function testFailedTermsInsertRollsBackRevisionAndHistory(): void
    {
        $this->store->db->exec("CREATE TRIGGER reject_price BEFORE INSERT ON terms WHEN NEW.minor=1499 BEGIN SELECT RAISE(ABORT, 'test'); END;");
        try {
            $this->api->call('POST', "contracts/$this->id/terms", ['revision'=>1,'from'=>'2024-04-01','minor'=>1499]);
            self::fail('Expected database failure');
        } catch (PDOException) {
            $saved = $this->store->contracts->get($this->id);
            self::assertNotNull($saved);
            self::assertSame(1, $saved->revision);
            self::assertCount(1, $saved->conditions());
            self::assertSame(999, $saved->conditions()[0]->price->minor);
        }
    }

    public function testRetryAfterPartialDeliveryOnlySendsOutstandingReminder(): void
    {
        $this->api->create(['name'=>'Mobil', 'start'=>'2024-01-01', 'minor'=>499, 'cancelBy'=>'2024-03-16']);
        $today = new Day('2024-03-10');
        $sender = new class implements ReminderSender {
            public array $delivered = [];
            public bool $offlineForMobile = true;

            public function send(string $recipient, Reminder $reminder): void
            {
                if ($this->offlineForMobile && $reminder->name === 'Mobil') {
                    throw new RuntimeException('Testausfall');
                }
                $this->delivered[] = $reminder->name;
            }
        };
        try {
            (new SendReminders($this->store->reminders, $sender))->run('test@example.org', $today);
            self::fail('Versandfehler wurde verschluckt.');
        } catch (RuntimeException $error) {
            self::assertSame('Testausfall', $error->getMessage());
        }
        self::assertSame(['Internet'], $sender->delivered);

        $sender->offlineForMobile = false;
        $retry = new SendReminders($this->store->reminders, $sender);
        self::assertSame(1, $retry->run('test@example.org', $today));
        self::assertSame(0, $retry->run('test@example.org', $today));
        self::assertSame(['Internet', 'Mobil'], $sender->delivered);
    }

    public function testRepeatedReminderRunDoesNotResend(): void
    {
        $sender = new class implements ReminderSender {
            public array $messages = [];
            public function send(string $recipient, Reminder $reminder): void { $this->messages[] = [$recipient, $reminder->kind, $reminder->date->value]; }
        };
        $run = new SendReminders($this->store->reminders, $sender);
        $today = new Day('2024-03-10');
        self::assertSame(1, $run->run('test@example.org', $today));
        self::assertSame(0, $run->run('test@example.org', $today));
        self::assertSame([['test@example.org', 'Kündigungsfrist', '2024-03-15']], $sender->messages);
    }

    public function testWithdrawnChangeLeavesCurrentTermsAndRemovesItsReminders(): void
    {
        $today = new Day('2024-03-10');
        $from = '2024-04-03';
        $this->api->call('POST', "contracts/$this->id/terms", ['revision'=>1,'from'=>$from,'minor'=>1299,'decision'=>'2024-03-20']);
        $kinds = fn () => array_column($this->store->views->agenda($today), 'kind');
        self::assertContains('Entscheidungsfrist', $kinds());
        self::assertContains('Tarifänderung', $kinds());
        (new WithdrawTermsChangeHandler($this->store->contracts, $today))
            ->handle(new WithdrawTermsChangeCommand($this->id, 2, new Day($from)));
        $contract = $this->store->contracts->get($this->id);
        self::assertNotNull($contract);
        self::assertCount(1, $contract->conditions());
        self::assertSame(999, $contract->periodOn(new Day($from))?->terms->price->minor);
        self::assertNotContains('Entscheidungsfrist', $kinds());
        self::assertNotContains('Tarifänderung', $kinds());
        self::assertContains('Kündigungsfrist', $kinds());
    }

    public function testEffectiveChangeCannotBeWithdrawn(): void
    {
        $this->api->call('POST', "contracts/$this->id/terms", ['revision'=>1,'from'=>'2024-04-01','minor'=>1299]);
        $this->expectException(DomainException::class);
        $this->withdraw(2, '2024-04-01', '2024-04-01');
    }

    public function testInitialTermsCannotBeWithdrawnEvenBeforeContractStarts(): void
    {
        $this->expectException(DomainException::class);
        $this->withdraw(1, '2024-01-01', '2023-12-31');
    }

    public function testStaleRevisionCannotWithdrawChange(): void
    {
        $this->api->call('POST', "contracts/$this->id/terms", ['revision'=>1,'from'=>'2024-04-01','minor'=>1299]);
        $this->expectException(Conflict::class);
        $this->withdraw(1, '2024-04-01', '2024-03-10');
    }

    private function withdraw(int $revision, string $from, string $today): void
    {
        (new WithdrawTermsChangeHandler($this->store->contracts, new Day($today)))
            ->handle(new WithdrawTermsChangeCommand($this->id, $revision, new Day($from)));
    }

    public function testExportCopiesOnlyOneStore(): void
    {
        $path = tempnam(sys_get_temp_dir(), 'subsman-');
        self::assertNotFalse($path);
        try {
            $this->store->exportTo($path);
            $copy = new Sqlite($path);
            self::assertSame('Internet', $copy->contracts->get($this->id)?->details->name);
            self::assertFalse($copy->db->query("SELECT 1 FROM sqlite_master WHERE name='accounts'")->fetchColumn());
            unset($copy);
        } finally { unlink($path); }
    }
}
