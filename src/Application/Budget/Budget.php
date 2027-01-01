<?php
declare(strict_types=1);
namespace SubsMan\Application\Budget;

use SubsMan\Domain\Exception\InvalidValue;
use SubsMan\Domain\ValueObject\{Labels, Money};

/** Monthly limit for one currency. An empty category means all contracts. */
final readonly class Budget
{
    public function __construct(public string $category, public Money $limit)
    {
        if (mb_strlen($category) > Labels::MAX_LENGTH) { throw new InvalidValue('category'); }
        if ($limit->minor === 0) { throw new InvalidValue('minor'); }
    }
}
