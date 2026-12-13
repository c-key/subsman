<?php
declare(strict_types=1);
namespace SubsMan\Infrastructure\Persistence;

use SubsMan\Application\Dto\Reminder;
use SubsMan\Application\Port\{ContractReadModel, ReminderSchedule};
use SubsMan\Domain\ValueObject\Day;

final readonly class SqliteReminderRepository implements ReminderSchedule
{
    public function __construct(private SqlStatements $sql, private ContractReadModel $readModel) {}

    public function reminders(Day $today): iterable
    {
        foreach ($this->readModel->agenda($today) as $event) {
            yield new Reminder($event['key'], $event['name'], $event['kind'], new Day($event['date']), new Day($event['notify']));
        }
    }

    public function wasSent(string $key): bool
    {
        return (bool)$this->sql->execute('reminders/sent', [$key])->fetchColumn();
    }

    public function markSent(string $key): void
    {
        $this->sql->execute('reminders/mark', [$key, gmdate(DATE_ATOM)]);
    }
}
