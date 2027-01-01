<?php
declare(strict_types=1);
namespace SubsMan\Presentation\Http;

use SubsMan\Application\Contract\PaymentLedger;
use SubsMan\Application\Query\ContractViews;
use SubsMan\Domain\{Contract, Payment};
use SubsMan\Domain\ValueObject\{Cancellation, Day, DuePayment, TermsPeriod};

/** Maps one contract to its API representation. */
final class ContractOutput
{
    /** @return array<string, mixed> */
    public static function details(Contract $c, PaymentLedger $ledger, Day $today): array
    {
        $d = $c->details;
        return [
            'id' => $c->id, 'revision' => $c->revision, 'state' => ContractViews::state($c, $today),
            'name' => $d->name, 'start' => $c->start->value, 'ends' => $d->ends?->value,
            'payment' => $d->billing?->first->value, 'paymentEvery' => ContractViews::cycle($d->billing?->cycle),
            'renewal' => $d->renewal->date?->value, 'renewalEvery' => ContractViews::cycle($d->renewal->term),
            'notice' => ContractViews::cycle($d->renewal->notice), 'cancelBy' => $d->renewal->cancelBy?->value,
            'leadDays' => $d->leadDays->days, 'reminders' => $d->reminders, 'tracking' => $d->tracking->value,
            'trackedFrom' => $c->trackedFrom->value, 'suspendedOn' => $c->suspendedOn?->value,
            ...get_object_vars($d->labels),
            'cancellation' => self::cancellation($c->cancellation),
            ...self::upcoming($c, $today),
            'terms' => array_map(self::terms(...), $c->periods()),
            'open' => array_map(self::due(...), $ledger->open()),
            'payments' => array_map(self::payment(...), $ledger->settled()),
        ];
    }

    /** @return array<string, ?string> */
    private static function upcoming(Contract $c, Day $today): array
    {
        return [
            'nextPayment' => $c->nextPayment($today)?->value,
            'nextDeadline' => $c->nextDeadline($today)?->value,
            'nextRenewal' => $c->nextRenewal($today)?->value,
            'earliestEnd' => $c->earliestEnd($today)?->value,
        ];
    }

    /** @return array{sentOn: string, confirmedOn: ?string}|null */
    private static function cancellation(?Cancellation $cancellation): ?array
    {
        return $cancellation ? ['sentOn' => $cancellation->sentOn->value, 'confirmedOn' => $cancellation->confirmedOn?->value] : null;
    }

    /** @return array<string, mixed> */
    private static function terms(TermsPeriod $period): array
    {
        $terms = $period->terms;
        return [
            'from' => $terms->from->value, 'until' => $period->until?->value,
            'minor' => $terms->price->minor, 'currency' => $terms->price->currency,
            'provider' => $terms->provider, 'tier' => $terms->tier, 'description' => $terms->description, 'decision' => $terms->decision?->value,
            'billingFrom' => $terms->billing?->first->value, 'billingEvery' => ContractViews::cycle($terms->billing?->cycle),
            'every' => ContractViews::cycle($period->billing?->cycle),
        ];
    }

    /** @return array<string, mixed> */
    private static function due(DuePayment $due): array
    {
        return [
            'due' => $due->due->value, 'coveredUntil' => $due->coveredUntil?->value, 'minor' => $due->price->minor,
            'currency' => $due->price->currency, 'tier' => $due->tier,
        ];
    }

    /** @return array<string, mixed> */
    private static function payment(Payment $p): array
    {
        return [
            'due' => $p->due->value, 'coveredUntil' => $p->coveredUntil?->value, 'minor' => $p->amount->minor,
            'currency' => $p->amount->currency, 'tier' => $p->tier, 'status' => $p->status->value,
            'paidOn' => $p->paidOn?->value, 'note' => $p->note, 'automatic' => $p->automatic,
        ];
    }
}
