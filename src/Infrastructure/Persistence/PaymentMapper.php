<?php
declare(strict_types=1);
namespace SubsMan\Infrastructure\Persistence;

use SubsMan\Domain\{Payment, PaymentStatus};
use SubsMan\Domain\ValueObject\{Day, Money};

final class PaymentMapper
{
    /** @param array<string, mixed> $row */
    public static function fromRow(array $row): Payment
    {
        return new Payment($row['contract_id'], new Day($row['due']), PaymentStatus::from($row['status']),
            new Money($row['minor'], $row['currency']), $row['tier'], ContractMapper::day($row['covered_until']),
            ContractMapper::day($row['paid_on']), $row['note'], (bool)$row['automatic']);
    }

    /** @return list<int|string|null> */
    public static function parameters(Payment $p): array
    {
        return [$p->contractId, $p->due->value, $p->status->value, $p->amount->minor, $p->amount->currency,
            $p->tier, $p->coveredUntil?->value, $p->paidOn?->value, $p->note, (int)$p->automatic];
    }
}
