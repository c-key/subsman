<?php
declare(strict_types=1);
namespace SubsMan\Infrastructure\Persistence;

use SubsMan\Domain\{Contract, ContractDetails, PaymentTracking};
use SubsMan\Domain\ValueObject\{Billing, Cancellation, Cycle, CycleUnit, Day, Labels, LeadDays, Renewal};

final class ContractMapper
{
    /** @param array<string, mixed> $row */
    public static function fromRow(array $row): Contract
    {
        $first = self::day($row['payment']);
        $cancelled = self::day($row['cancelled_on']);
        return new Contract($row['id'], new Day($row['start']), new ContractDetails(
            $row['name'],
            $first ? new Billing($first, self::cycle($row, 'payment')) : null,
            new Renewal(self::day($row['renewal']), self::cycle($row, 'renewal'), self::cycle($row, 'notice'), self::day($row['cancel_by'])),
            self::day($row['ends']), new LeadDays(...array_map(intval(...), explode(',', $row['remind_before']))), (bool)$row['reminders'], PaymentTracking::from($row['tracking']),
            new Labels($row['category'], $row['profile'], $row['payment_method'], $row['color'], $row['notes'], $row['link'],
                $row['tags'] === null ? [] : explode("\n", $row['tags'])),
        ), new Day($row['tracked_from']), self::day($row['suspended_on']), $row['revision'], $cancelled ? new Cancellation($cancelled, self::day($row['cancel_confirmed_on'])) : null);
    }

    /** @return array<string, int|string|null> */
    public static function parameters(Contract $c): array
    {
        $d = $c->details;
        return [
            'id' => $c->id, 'name' => $d->name, 'start' => $c->start->value,
            'payment' => $d->billing?->first->value, ...self::columns('payment', $d->billing?->cycle),
            'renewal' => $d->renewal->date?->value, ...self::columns('renewal', $d->renewal->term),
            ...self::columns('notice', $d->renewal->notice), 'cancel_by' => $d->renewal->cancelBy?->value,
            'ends' => $d->ends?->value, 'remind_before' => implode(',', $d->leadDays->days), 'reminders' => (int)$d->reminders,
            'tracking' => $d->tracking->value, 'tracked_from' => $c->trackedFrom->value, 'suspended_on' => $c->suspendedOn?->value,
            'cancelled_on' => $c->cancellation?->sentOn->value, 'cancel_confirmed_on' => $c->cancellation?->confirmedOn?->value,
            'category' => $d->labels->category, 'profile' => $d->labels->profile,
            'payment_method' => $d->labels->paymentMethod, 'color' => $d->labels->color, 'notes' => $d->labels->notes, 'link' => $d->labels->link,
        ];
    }

    public static function day(?string $value): ?Day { return $value === null ? null : new Day($value); }

    /** @param array<string, mixed> $row */
    public static function cycle(array $row, string $prefix): ?Cycle
    {
        $count = $row[$prefix . '_count'];
        return $count === null ? null : new Cycle($count, CycleUnit::from($row[$prefix . '_unit']));
    }

    /** @return array<string, int|string|null> */
    private static function columns(string $prefix, ?Cycle $cycle): array
    {
        return [$prefix . '_count' => $cycle?->count, $prefix . '_unit' => $cycle?->unit->value];
    }
}
