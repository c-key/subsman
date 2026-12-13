<?php
declare(strict_types=1);

use PHPUnit\Framework\TestCase;
use Vertragsplaner\Application\Dto\Reminder;
use Vertragsplaner\Application\Exception\Conflict;
use Vertragsplaner\Application\Port\ReminderSender;
use Vertragsplaner\Application\UseCase\{SaveContract, SendReminders};
use Vertragsplaner\Domain\ValueObject\Day;
use Vertragsplaner\Infrastructure\Sqlite;

final class ContractWorkflowTest extends TestCase
{
    private function create(Sqlite $store): string
    {
        return (new SaveContract($store))->create(['name'=>'Internet','start'=>'2024-01-01','payment'=>'2024-01-31','paymentMonths'=>1,'minor'=>999,'cancelBy'=>'2024-03-15','renewal'=>'2024-04-01']);
    }

    public function testTermsHistoryAndMonthEndSchedule(): void
    {
        $store = new Sqlite(':memory:');
        $id = $this->create($store);
        (new SaveContract($store))->changeTerms($id, ['revision'=>1,'from'=>'2024-04-01','minor'=>1299,'decision'=>'2024-03-20'], false);
        $contract = $store->get($id);
        self::assertNotNull($contract);
        self::assertSame(999, $contract->activeOn(new Day('2024-03-31'))?->price->minor);
        self::assertSame(1299, $contract->activeOn(new Day('2024-04-01'))?->price->minor);
        self::assertSame(999, $store->overview(new Day('2024-03-31'))[0]['minor']);
        self::assertSame('2024-02-29', $contract->nextPayment(new Day('2024-02-01'))?->value);
        self::assertSame('2024-03-31', $contract->nextPayment(new Day('2024-03-01'))?->value);
    }

    public function testStoresAreSeparatedAndStaleWritesRejected(): void
    {
        $first = new Sqlite(':memory:');
        $second = new Sqlite(':memory:');
        $id = $this->create($first);
        self::assertNull($second->get($id));
        self::assertSame([], $second->overview(new Day('2024-03-15')));
        $stale = $first->get($id);
        self::assertNotNull($stale);
        (new SaveContract($first))->changeTerms($id, ['revision'=>1,'from'=>'2024-04-01','minor'=>1499], false);
        $this->expectException(Conflict::class);
        $first->save($stale);
    }

    public function testRepeatedReminderRunDoesNotResend(): void
    {
        $store = new Sqlite(':memory:');
        $this->create($store);
        $sender = new class implements ReminderSender {
            public array $messages = [];
            public function send(string $recipient, Reminder $reminder): void { $this->messages[] = [$recipient, $reminder->kind, $reminder->date->value]; }
        };
        $run = new SendReminders($store, $sender);
        $today = new Day('2024-03-10');
        self::assertSame(1, $run->run('test@example.org', $today));
        self::assertSame(0, $run->run('test@example.org', $today));
        self::assertSame([['test@example.org', 'Kündigungsfrist', '2024-03-15']], $sender->messages);
    }

    public function testWithdrawnChangeLeavesCurrentTermsAndRemovesItsReminders(): void
    {
        $store = new Sqlite(':memory:');
        $id = $this->create($store);
        $save = new SaveContract($store);
        $today = new Day('2024-03-10');
        $from = '2024-04-03';
        $save->changeTerms($id, ['revision'=>1,'from'=>$from,'minor'=>1299,'decision'=>'2024-03-20'], false);
        $kinds = static fn () => array_column($store->agenda($today), 'kind');
        self::assertContains('Entscheidungsfrist', $kinds());
        self::assertContains('Tarifänderung', $kinds());

        $save->withdrawTerms($id, ['revision'=>2,'from'=>$from], $today);
        $contract = $store->get($id);
        self::assertNotNull($contract);
        self::assertCount(1, $contract->conditions());
        self::assertSame(999, $contract->activeOn(new Day($from))?->price->minor);
        self::assertNotContains('Entscheidungsfrist', $kinds());
        self::assertNotContains('Tarifänderung', $kinds());
        self::assertContains('Kündigungsfrist', $kinds());
    }

    public function testEffectiveChangeCannotBeWithdrawn(): void
    {
        $store = new Sqlite(':memory:');
        $id = $this->create($store);
        $save = new SaveContract($store);
        $save->changeTerms($id, ['revision'=>1,'from'=>'2024-04-01','minor'=>1299], false);
        $this->expectException(DomainException::class);
        $save->withdrawTerms($id, ['revision'=>2,'from'=>'2024-04-01'], new Day('2024-04-01'));
    }

    public function testInitialTermsCannotBeWithdrawnEvenBeforeContractStarts(): void
    {
        $store = new Sqlite(':memory:');
        $id = $this->create($store);
        $this->expectException(DomainException::class);
        (new SaveContract($store))->withdrawTerms($id, ['revision'=>1,'from'=>'2024-01-01'], new Day('2023-12-31'));
    }

    public function testStaleRevisionCannotWithdrawChange(): void
    {
        $store = new Sqlite(':memory:');
        $id = $this->create($store);
        $save = new SaveContract($store);
        $save->changeTerms($id, ['revision'=>1,'from'=>'2024-04-01','minor'=>1299], false);
        $this->expectException(Conflict::class);
        $save->withdrawTerms($id, ['revision'=>1,'from'=>'2024-04-01'], new Day('2024-03-10'));
    }

    public function testExportCopiesOnlyOneStore(): void
    {
        $store = new Sqlite(':memory:');
        $id = $this->create($store);
        $path = tempnam(sys_get_temp_dir(), 'subsman-');
        self::assertNotFalse($path);
        try {
            $store->query('VACUUM INTO ?', [$path]);
            $copy = new Sqlite($path);
            self::assertSame('Internet', $copy->get($id)?->name);
            self::assertFalse($copy->query("SELECT 1 FROM sqlite_master WHERE name='accounts'")->fetchColumn());
            unset($copy);
        } finally { unlink($path); }
    }
}
