<?php
declare(strict_types=1);
namespace SubsMan\Infrastructure\Persistence;

use SubsMan\Application\Dto\ReminderRun;
use SubsMan\Application\Port\ReminderRunLog;

final readonly class SqliteReminderRunLog implements ReminderRunLog
{
    public function __construct(private SqlStatements $sql) {}

    #[\Override]
    public function save(ReminderRun $run): void { $this->sql->execute('reminders/put-run', [$run->finished, $run->sent, $run->failed]); }

    #[\Override]
    public function last(): ?ReminderRun
    {
        $row = $this->sql->execute('reminders/last-run')->fetch();
        return $row ? new ReminderRun($row['finished'], $row['sent'], $row['failed']) : null;
    }
}
