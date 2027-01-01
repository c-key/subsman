<?php
declare(strict_types=1);
namespace SubsMan\Infrastructure\Persistence;

use SubsMan\Application\Budget\Budget;
use SubsMan\Application\Port\BudgetRepository;
use SubsMan\Domain\ValueObject\Money;

final readonly class SqliteBudgetRepository implements BudgetRepository
{
    public function __construct(private SqlStatements $sql) {}

    #[\Override]
    public function all(): array
    {
        return array_map(
            static fn(array $row): Budget => new Budget($row['category'], new Money($row['minor'], $row['currency'])),
            array_values($this->sql->execute('budgets/all')->fetchAll()),
        );
    }

    #[\Override]
    public function save(Budget $budget): bool
    {
        $values = ['category' => $budget->category, 'currency' => $budget->limit->currency, 'minor' => $budget->limit->minor];
        return $this->sql->execute('budgets/put', $values)->rowCount() > 0;
    }

    #[\Override]
    public function remove(string $category, string $currency): void
    {
        $this->sql->execute('budgets/remove', [$category, $currency]);
    }
}
