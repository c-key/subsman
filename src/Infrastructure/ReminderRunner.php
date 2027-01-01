<?php
declare(strict_types=1);
namespace SubsMan\Infrastructure;

use SubsMan\Application\Dto\{Account, ReminderRun};
use SubsMan\Application\Port\MailSender;
use SubsMan\Application\UseCase\SendReminders;
use SubsMan\Domain\ValueObject\Day;
use SubsMan\Infrastructure\Mail\CountingMailSender;

/** Sends the due reminders of all accounts and records the run. */
final readonly class ReminderRunner
{
    /** @param \Closure(string $accountId, \Throwable $cause): void $onError */
    public function __construct(private Installation $app, private MailSender $sender, private \Closure $onError) {}

    public function run(Day $today, int $now): ReminderRun
    {
        $counter = new CountingMailSender($this->sender);
        $failed = 0;
        foreach ($this->app->accounts->all() as $listed) {
            // Read again, because opening the file of an account removed meanwhile would create it anew.
            $account = $this->app->accounts->get($listed->id);
            if ($account && !$account->blocked && !$this->remind($account, $counter, $today)) { ++$failed; }
        }
        $run = new ReminderRun($now, $counter->sent, $failed);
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
