<?php
declare(strict_types=1);
namespace SubsMan\Infrastructure;

use PDO;
use SubsMan\Application\Port\{ContractReadModel, ContractRepository, ReminderSchedule};
use SubsMan\Infrastructure\Persistence\{ConnectionFactory, SqlStatements, SqliteContractRepository, SqliteContractReadModel, SqliteReminderRepository};

/** One account's adapters share a single migrated connection. */
final readonly class Sqlite
{
    public PDO $db;
    public ContractRepository $contracts;
    public ContractReadModel $views;
    public ReminderSchedule $reminders;
    private SqlStatements $sql;

    public function __construct(string $file)
    {
        $this->db = ConnectionFactory::contracts($file);
        $this->sql = new SqlStatements($this->db);
        $this->contracts = new SqliteContractRepository($this->sql);
        $this->views = new SqliteContractReadModel($this->sql);
        $this->reminders = new SqliteReminderRepository($this->sql, $this->views);
    }

    public function exportTo(string $path): void
    {
        $this->sql->execute('contracts/export', [$path]);
    }
}
