<?php
declare(strict_types=1);

use PHPUnit\Framework\Attributes\{Group, PreserveGlobalState, RunTestsInSeparateProcesses};
use SubsMan\Application\Access\Role;
use SubsMan\Application\Dto\{Account, Mail, ReminderRun};
use SubsMan\Application\Port\{ChannelSender, MailSender};
use SubsMan\Application\Preference\{Channel, ChannelKind};
use SubsMan\Domain\ValueObject\Day;
use SubsMan\Infrastructure\ReminderRunner;
use SubsMan\Tests\{Api, KernelCase};

/** Reminders of several accounts with real files in a temporary folder. */
#[Group('classic'), Group('process')]
#[RunTestsInSeparateProcesses]
#[PreserveGlobalState(false)]
final class ReminderRunTest extends KernelCase
{
    private const int NOW = 1_800_000_000;
    private string $anna;
    private string $bernd;
    private string $vera;
    /** @var list<string> */
    private array $errors = [];

    protected function setUp(): void
    {
        parent::setUp();
        [$this->anna, $this->bernd, $this->vera] = array_map(static fn(string $c): string => str_repeat($c, 32), ['a', 'b', 'c']);
        $this->app->accounts->add(new Account($this->vera, 'vera@example.org', 'Vera', Role::Viewer), 'hash');
    }

    /** @param list<int> $leadDays */
    private function contract(string $owner, string $name, array $leadDays = [14]): void
    {
        new Api($this->app->store($owner), new Day('2026-03-01'))->create(['name' => $name, 'start' => '2026-01-01', 'payment' => '2026-04-20', 'minor' => 1, 'leadDays' => $leadDays]);
    }

    /** @return array{list<string>, ReminderRun} recipients with the lines of their mails */
    private function remind(string $today, string $unreachable = '', ?ChannelSender $channels = null): array
    {
        $sender = new class($unreachable) implements MailSender {
            /** @var list<string> */
            public array $mails = [];
            public function __construct(private readonly string $unreachable) {}
            #[\Override]
            public function send(string $recipient, Mail $mail): void
            {
                if ($recipient === $this->unreachable) { throw new RuntimeException('Testausfall'); }
                $this->mails[] = strstr($recipient, '@', true) . ': ' . str_replace("\n", ', ', trim($mail->body));
            }
        };
        $run = new ReminderRunner($this->app, $sender, $channels ?? $this->app->channels(), function (string $id, Throwable $cause): void { $this->errors[] = $id . ' ' . $cause->getMessage(); })->run(new Day($today), self::NOW);
        return [$sender->mails, $run];
    }

    public function testEachLeadTimeIsSentOnceAndMissedOnesAreSkipped(): void
    {
        $this->contract($this->bernd, 'Strom', [30, 7, 1]);
        $this->contract($this->bernd, 'Gas', [30]);
        $this->contract($this->bernd, 'Wasser', [1]);
        $sent = [];
        foreach (['2026-03-20', '2026-03-21', '2026-03-22', '2026-04-19', '2026-04-20'] as $today) {
            $mails = $this->remind($today)[0];
            sort($mails);
            $sent[$today] = array_map(static fn(string $mail): string => explode(', ', $mail)[0], $mails);
        }
        self::assertSame(['2026-03-20' => [], '2026-03-21' => ['bernd: Gas', 'bernd: Strom'], '2026-03-22' => [], '2026-04-19' => ['bernd: Strom', 'bernd: Wasser'], '2026-04-20' => []], $sent);
    }

    public function testViewersAreRemindedOnlyWhereTheyWantItAndOnTheirOwn(): void
    {
        $this->contract($this->anna, 'Internet');
        $this->contract($this->bernd, 'Strom');
        foreach ([$this->anna, $this->bernd] as $owner) { $this->app->shares->add($owner, $this->vera); }
        $this->app->shares->add($this->anna, $this->bernd);
        $payment = 'Zahlung am 20.04.2026';
        self::assertSame(["anna: Internet, $payment", "bernd: Strom, $payment"], $this->remind('2026-04-10')[0]);

        $this->app->shares->setReminders($this->bernd, $this->vera, true);
        $this->app->shares->setReminders($this->anna, $this->bernd, true);
        self::assertSame(["bernd: Internet, $payment, Vertrag von Anna", "vera: Strom, $payment, Vertrag von Bernd"], $this->remind('2026-04-11')[0]);
        self::assertSame([], $this->remind('2026-04-12')[0]);
    }

    public function testBlockedAccountsNeitherGetNorCauseReminders(): void
    {
        $this->contract($this->anna, 'Internet');
        $this->contract($this->bernd, 'Strom');
        foreach ([$this->anna, $this->bernd] as $owner) {
            $this->app->shares->add($owner, $this->vera);
            $this->app->shares->setReminders($owner, $this->vera, true);
        }
        $this->app->accounts->setAccess($this->bernd, Role::Editor, true);
        $sent = $this->remind('2026-04-10')[0];
        self::assertSame(['anna', 'vera'], array_map(static fn(string $mail): string => (string)strstr($mail, ':', true), $sent));
        self::assertStringContainsString('Internet', $sent[1]);
        $this->app->accounts->setAccess($this->vera, Role::Viewer, true);
        $this->contract($this->anna, 'Telefon');
        self::assertCount(1, $this->remind('2026-04-11')[0]);
    }

    public function testChannelReplacesTheMailAndFallsBackToIt(): void
    {
        $this->contract($this->anna, 'Internet');
        $this->contract($this->bernd, 'Strom');
        $channels = new class implements ChannelSender {
            /** @var list<string> */
            public array $messages = [];
            public bool $broken = false;
            #[\Override]
            public function send(Channel $channel, Mail $message): void
            {
                if ($this->broken) { throw new RuntimeException('Testausfall'); }
                $this->messages[] = $channel->address . ' ' . $message->body;
            }
        };
        $this->app->store($this->bernd)->preferences->saveChannel(new Channel(ChannelKind::Ntfy, 'https://ntfy.example.org/bernd'));
        [$mails, $run] = $this->remind('2026-04-10', channels: $channels);
        self::assertSame(['anna: Internet, Zahlung am 20.04.2026'], $mails);
        self::assertSame(["https://ntfy.example.org/bernd Strom\nZahlung am 20.04.2026\n"], $channels->messages);
        self::assertSame([2, 0], [$run->sent, $run->failed]);

        $channels->broken = true;
        $this->contract($this->bernd, 'Gas');
        [$mails, $run] = $this->remind('2026-04-10', channels: $channels);
        self::assertCount(1, $mails);
        self::assertStringStartsWith('bernd: Gas, Zahlung am 20.04.2026, , Der Versand über ntfy ist fehlgeschlagen', $mails[0]);
        self::assertSame([1, 0], [$run->sent, $run->failed]);
        self::assertSame([], $this->remind('2026-04-11', channels: $channels)[0]);
    }

    public function testRunIsRecordedWithFailedAccounts(): void
    {
        $this->contract($this->anna, 'Internet');
        $this->contract($this->bernd, 'Strom');
        foreach ([$this->anna, $this->bernd] as $owner) {
            $this->app->shares->add($owner, $this->vera);
            $this->app->shares->setReminders($owner, $this->vera, true);
        }
        self::assertNull($this->app->reminderRuns->last());
        $run = $this->remind('2026-04-10', 'vera@example.org')[1];
        self::assertEquals(new ReminderRun(self::NOW, 2, 1), $run);
        self::assertEquals($run, $this->app->reminderRuns->last());
        self::assertSame(["$this->vera Testausfall", "$this->vera Testausfall"], $this->errors);
        self::assertEquals(new ReminderRun(self::NOW, 2, 0), $this->remind('2026-04-10')[1]);
    }
}
