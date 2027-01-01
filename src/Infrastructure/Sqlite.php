<?php
declare(strict_types=1);
namespace SubsMan\Infrastructure;

use PDO;
use SubsMan\Application\Port\{BudgetRepository, ContractRepository, LabelRepository, PaymentRepository, PreferenceRepository, ReminderSchedule, TemplateRepository};
use SubsMan\Application\Query\{ContractViews, CostViews, MonthView};
use SubsMan\Infrastructure\Persistence\{ConnectionFactory, SqlStatements, SqliteBudgetRepository, SqliteContractRepository, SqliteLabelRepository, SqlitePaymentRepository, SqlitePreferenceRepository, SqliteReminderRepository, SqliteTemplateRepository};

/** One account's adapters share a single migrated connection. */
final readonly class Sqlite
{
    public PDO $db;
    public ContractRepository $contracts;
    public PaymentRepository $payments;
    public LabelRepository $labels;
    public TemplateRepository $templates;
    public PreferenceRepository $preferences;
    public BudgetRepository $budgets;
    public ContractViews $views;
    public CostViews $costs;
    public MonthView $month;
    public ReminderSchedule $reminders;
    private SqlStatements $sql;

    public function __construct(string $file)
    {
        $this->db = ConnectionFactory::contracts($file);
        $this->sql = new SqlStatements($this->db);
        $this->contracts = new SqliteContractRepository($this->sql);
        $this->payments = new SqlitePaymentRepository($this->sql);
        $this->templates = new SqliteTemplateRepository($this->sql);
        $this->labels = new SqliteLabelRepository($this->sql, $this->templates);
        $this->preferences = new SqlitePreferenceRepository($this->sql);
        $this->budgets = new SqliteBudgetRepository($this->sql);
        $this->costs = new CostViews($this->contracts, $this->payments);
        $this->month = new MonthView($this->contracts, $this->payments);
        $this->views = new ContractViews($this->contracts, $this->payments);
        $this->reminders = new SqliteReminderRepository($this->sql, $this->views);
    }

    /** Reminders of another account's contracts, sent ones are remembered here. */
    public function remindersFor(self $owner): ReminderSchedule { return new SqliteReminderRepository($this->sql, $owner->views); }

    public function exportTo(string $path): void
    {
        $this->sql->execute('contracts/export', [$path]);
    }
}
