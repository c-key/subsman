<?php
declare(strict_types=1);
namespace SubsMan\Infrastructure;

use SubsMan\Application\Dto\{Account, ReminderRun};
use SubsMan\Application\Port\{ChannelSender, MailSender};
use SubsMan\Application\Preference\Channel;
use SubsMan\Application\UseCase\SendReminders;
use SubsMan\Domain\ValueObject\Day;
use SubsMan\Infrastructure\Mail\{ChannelMailSender, CountingMailSender};

/** Sends the due reminders of all accounts and records the run. */
final readonly class ReminderRunner
{
    /** @param \Closure(string $accountId, \Throwable $cause): void $onError */
    public function __construct(private Installation $app, private MailSender $mails, private ChannelSender $channels, private \Closure $onError) {}

    public function run(Day $today, int $now): ReminderRun
    {
        $sent = $failed = 0;
        foreach ($this->app->accounts->all() as $listed) {
            // Read again, because opening the file of an account removed meanwhile would create it anew.
            $account = $this->app->accounts->get($listed->id);
            if (!$account || $account->blocked) { continue; }
            $sender = new CountingMailSender(new ChannelMailSender(fn(): ?Channel => $this->app->store($account->id)->preferences->channel(), $this->channels, $this->mails));
            if (!$this->remind($account, $sender, $today)) { ++$failed; }
            $sent += $sender->sent;
        }
        $run = new ReminderRun($now, $sent, $failed);
        $this->app->reminderRuns->save($run);
        return $run;
    }

    /** One owner's broken contracts must not hold back the reminders for the others. */
    private function remind(Account $account, MailSender $sender, Day $today): bool
    {
        $complete = true;
        $owners = $this->app->shares->reminding($account->id);
        foreach ($account->isActiveEditor() ? [$account, ...$owners] : $owners as $owner) {
            try {
                $own = $this->app->store($account->id);
                $foreign = $owner->id === $account->id ? null : $owner->name();
                $schedule = $foreign === null ? $own->reminders : $own->remindersFor($this->app->store($owner->id));
                new SendReminders($schedule, $sender)->run($account->email, $today, $foreign);
            } catch (\Throwable $cause) {
                $complete = false;
                ($this->onError)($account->id, $cause);
            }
        }
        return $complete;
    }
}
