<?php
declare(strict_types=1);
namespace SubsMan\Infrastructure\Persistence;

use SubsMan\Domain\Contract;
use SubsMan\Domain\ValueObject\Day;

final class ContractMapper
{
    public static function fromRow(array $row): Contract
    {
        $day = static fn (?string $value) => $value === null ? null : new Day($value);
        return new Contract(
            $row['id'], $row['name'], new Day($row['start']), $day($row['payment']),
            $row['payment_months'], $day($row['renewal']), $day($row['cancel_by']),
            $day($row['ends']), $row['lead_days'], $row['revision']
        );
    }

    public static function parameters(Contract $c): array
    {
        return [$c->name, $c->start->value, $c->payment?->value, $c->paymentMonths,
            $c->renewal?->value, $c->cancelBy?->value, $c->ends?->value, $c->leadDays, $c->id];
    }
}
