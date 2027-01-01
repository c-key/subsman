<?php
declare(strict_types=1);
namespace SubsMan\Application\Port;

use SubsMan\Application\Budget\Budget;

interface BudgetRepository
{
    /** @return list<Budget> */
    public function all(): array;
    /** Replaces the budget of the same category and currency. Returns false if the category is missing. */
    public function save(Budget $budget): bool;
    public function remove(string $category, string $currency): void;
}
