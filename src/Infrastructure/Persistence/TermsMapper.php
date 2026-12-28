<?php
declare(strict_types=1);
namespace SubsMan\Infrastructure\Persistence;

use SubsMan\Domain\ValueObject\{Billing, Day, Money, Terms};

final class TermsMapper
{
    /** @param array<string, mixed> $row */
    public static function fromRow(array $row): Terms
    {
        $first = ContractMapper::day($row['billing_first']);
        return new Terms(new Day($row['starts']), new Money($row['minor'], $row['currency']),
            $row['tier'], $row['description'], ContractMapper::day($row['decision']),
            $first ? new Billing($first, ContractMapper::cycle($row, 'billing')) : null, $row['provider']);
    }

    /** @return list<int|string|null> */
    public static function parameters(string $id, Terms $terms): array
    {
        return [$id, $terms->from->value, $terms->price->minor, $terms->price->currency,
            $terms->tier, $terms->description, $terms->decision?->value,
            $terms->billing?->first->value, $terms->billing?->cycle?->count, $terms->billing?->cycle?->unit->value, $terms->provider];
    }
}
