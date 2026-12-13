<?php
declare(strict_types=1);
namespace SubsMan\Infrastructure\Persistence;

use SubsMan\Domain\ValueObject\{Day, Money, Terms};

final class TermsMapper
{
    public static function fromRow(array $row): Terms
    {
        return new Terms(new Day($row['starts']), new Money($row['minor'], $row['currency']),
            $row['tier'], $row['description'], $row['decision'] === null ? null : new Day($row['decision']));
    }

    public static function parameters(string $id, Terms $terms): array
    {
        return [$id, $terms->from->value, $terms->price->minor, $terms->price->currency,
            $terms->tier, $terms->description, $terms->decision?->value];
    }
}
