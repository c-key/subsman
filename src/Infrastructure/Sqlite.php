<?php
declare(strict_types=1);
namespace SubsMan\Infrastructure;

use PDO;
use SubsMan\Application\Port\{ContractRepository, LabelRepository, PaymentRepository, PreferenceRepository, ReminderSchedule};
use SubsMan\Application\Query\ContractViews;
use SubsMan\Infrastructure\Persistence\{ConnectionFactory, SqlStatements, SqliteContractRepository, SqliteLabelRepository, SqlitePaymentRepository, SqlitePreferenceRepository, SqliteReminderRepository};

/** One account's adapters share a single migrated connection. */
final readonly class Sqlite
{
    public PDO $db;
    public ContractRepository $contracts;
    public PaymentRepository $payments;
    public LabelRepository $labels;
    public PreferenceRepository $preferences;
    public ContractViews $views;
    public ReminderSchedule $reminders;
    private SqlStatements $sql;

    public function __construct(string $file)
    {
        $this->db = ConnectionFactory::contracts($file);
        $this->sql = new SqlStatements($this->db);
        $this->contracts = new SqliteContractRepository($this->sql);
        $this->payments = new SqlitePaymentRepository($this->sql);
        $this->labels = new SqliteLabelRepository($this->sql);
        $this->preferences = new SqlitePreferenceRepository($this->sql);
        $this->views = new ContractViews($this->contracts, $this->payments);
        $this->reminders = new SqliteReminderRepository($this->sql, $this->views);
    }

    public function exportTo(string $path): void
    {
        $this->sql->execute('contracts/export', [$path]);
    }
}
