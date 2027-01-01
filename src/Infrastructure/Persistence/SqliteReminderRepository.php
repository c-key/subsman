<?php
declare(strict_types=1);
namespace SubsMan\Infrastructure\Persistence;

use SubsMan\Application\Dto\Reminder;
use SubsMan\Application\Port\ReminderSchedule;
use SubsMan\Application\Query\ContractViews;
use SubsMan\Domain\ValueObject\Day;

/** Deliveries belong to the recipient, the views may be those of another account. */
final readonly class SqliteReminderRepository implements ReminderSchedule
{
    public function __construct(private SqlStatements $sql, private ContractViews $views) {}

    #[\Override]
    public function reminders(Day $today): iterable
    {
        foreach ($this->views->agenda($today) as $event) {
            if ($event['lead'] === null) { continue; }
            yield new Reminder($event['key'], $event['name'], $event['kind'], new Day($event['date']), $event['lead']);
        }
    }

    #[\Override]
    public function wasSent(Reminder $reminder): bool
    {
        return (bool)$this->sql->execute('reminders/sent', [$reminder->key, $reminder->lead])->fetchColumn();
    }

    #[\Override]
    public function markSent(Reminder $reminder): void
    {
        $this->sql->execute('reminders/mark', [$reminder->key, $reminder->lead, gmdate(DATE_ATOM)]);
    }
}
