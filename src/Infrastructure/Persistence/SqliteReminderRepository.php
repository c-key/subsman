<?php
declare(strict_types=1);
namespace SubsMan\Infrastructure\Persistence;

use SubsMan\Application\Dto\Reminder;
use SubsMan\Application\Port\ReminderSchedule;
use SubsMan\Application\Query\ContractViews;
use SubsMan\Domain\ValueObject\Day;

final readonly class SqliteReminderRepository implements ReminderSchedule
{
    public function __construct(private SqlStatements $sql, private ContractViews $views) {}

    #[\Override]
    public function reminders(Day $today): iterable
    {
        foreach ($this->views->agenda($today) as $event) {
            if ($event['notify'] === null) { continue; }
            yield new Reminder($event['key'], $event['name'], $event['kind'], new Day($event['date']), new Day($event['notify']));
        }
    }

    #[\Override]
    public function wasSent(string $key): bool
    {
        return (bool)$this->sql->execute('reminders/sent', [$key])->fetchColumn();
    }

    #[\Override]
    public function markSent(string $key): void
    {
        $this->sql->execute('reminders/mark', [$key, gmdate(DATE_ATOM)]);
    }
}
