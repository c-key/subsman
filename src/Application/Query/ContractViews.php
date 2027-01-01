<?php
declare(strict_types=1);
namespace SubsMan\Application\Query;

use SubsMan\Application\Contract\PaymentLedger;
use SubsMan\Application\Port\{ContractRepository, PaymentRepository};
use SubsMan\Domain\Contract;
use SubsMan\Domain\ValueObject\{Cycle, Day, DuePayment, TermsPeriod};

/** Read side for list and agenda. Dates come from the aggregate, so there is one calendar logic. */
final readonly class ContractViews
{
    public function __construct(private ContractRepository $contracts, private PaymentRepository $payments) {}

    /** @return list<array<string, mixed>> */
    public function overview(Day $today): array
    {
        $payments = $this->payments->all();
        return array_map(
            fn(Contract $c): array => $this->card($c, new PaymentLedger($c, $payments[$c->id] ?? [], $today), $today),
            $this->contracts->all(),
        );
    }

    /** @return list<array{id:string,name:string,kind:string,date:string,lead:?int,key:string}> lead is the lead time of the due reminder */
    public function agenda(Day $today): array
    {
        $events = [];
        foreach ($this->contracts->all() as $contract) {
            if (!$contract->hasEnded($today)) { array_push($events, ...$this->events($contract, $today)); }
        }
        usort($events, static fn(array $a, array $b): int => [$a['date'], $a['key']] <=> [$b['date'], $b['key']]);
        return $events;
    }

    /**
     * The agenda with all payments of the next twelve months instead of only the next one.
     * @return list<array{name: string, kind: string, date: string, key: string}>
     */
    public function calendar(Day $today): array
    {
        $events = [];
        foreach ($this->agenda($today) as $event) {
            if ($event['kind'] !== 'Zahlung') { $events[] = ['name' => $event['name'], 'kind' => $event['kind'], 'date' => $event['date'], 'key' => $event['key']]; }
        }
        $until = $today->plusMonths(12);
        foreach ($this->contracts->all() as $contract) {
            foreach ($contract->payments($today, $until) as $payment) {
                $events[] = ['name' => $contract->details->name, 'kind' => 'Zahlung', 'date' => $payment->due->value, 'key' => implode(':', [$contract->id, 'Zahlung', $payment->due->value, ''])];
            }
        }
        usort($events, static fn(array $a, array $b): int => [$a['date'], $a['key']] <=> [$b['date'], $b['key']]);
        return $events;
    }

    /** @return array<string, mixed> */
    private function card(Contract $c, PaymentLedger $ledger, Day $today): array
    {
        $state = self::state($c, $today);
        $period = $state === 'ended' ? null : $c->periodOn($today) ?? $c->periods()[0] ?? null;
        $labels = $c->details->labels;
        return [
            'id' => $c->id, 'revision' => $c->revision, 'name' => $c->details->name, 'state' => $state,
            'category' => $labels->category, 'profile' => $labels->profile,
            'paymentMethod' => $labels->paymentMethod, 'color' => $labels->color, 'tags' => $labels->tags,
            'start' => $c->start->value, 'ends' => $c->details->ends?->value,
            'cancellation' => $c->cancellation ? ($c->cancellation->confirmedOn ? 'confirmed' : 'sent') : null,
            ...self::price($period),
            'nextPayment' => $c->nextPayment($today)?->value,
            'nextDeadline' => $c->nextDeadline($today)?->value,
            'nextRenewal' => $c->nextRenewal($today)?->value,
            'yearlyMinor' => $c->yearlyMinor($today),
            'open' => array_map(static fn(DuePayment $p): array => [
                'due' => $p->due->value, 'minor' => $p->price->minor, 'currency' => $p->price->currency,
            ], $ledger->open()),
        ];
    }

    /** @return array<string, mixed> */
    private static function price(?TermsPeriod $period): array
    {
        return [
            'minor' => $period?->terms->price->minor, 'currency' => $period?->terms->price->currency, 'tier' => $period?->terms->tier,
            'provider' => $period?->terms->provider ?? '',
            'paymentEvery' => self::cycle($period?->billing?->cycle),
        ];
    }

    /** @return array{count:int,unit:string}|null */
    public static function cycle(?Cycle $cycle): ?array
    {
        return $cycle ? ['count' => $cycle->count, 'unit' => $cycle->unit->value] : null;
    }

    public static function state(Contract $contract, Day $today): string
    {
        return match (true) {
            $contract->hasEnded($today) => 'ended',
            $contract->suspendedOn !== null => 'suspended',
            $today->isBefore($contract->start) => 'upcoming',
            default => 'active',
        };
    }

    /** @return list<array{id:string,name:string,kind:string,date:string,lead:?int,key:string}> */
    private function events(Contract $c, Day $today): array
    {
        $dates = [
            ['Zahlung', $c->nextPayment($today), ''],
            ['Kündigungsfrist', $c->nextDeadline($today), ''],
            ['Verlängerung', $c->nextRenewal($today), ''],
        ];
        foreach ($c->conditions() as $terms) {
            if ($terms->from->isBefore($today)) { continue; }
            if ($terms->from->value !== $c->start->value) { $dates[] = ['Tarifänderung', $terms->from, '']; }
            $dates[] = ['Entscheidungsfrist', $terms->decision, $terms->from->value];
        }
        $events = [];
        foreach ($dates as [$kind, $date, $suffix]) {
            if (!$date || $date->isBefore($today)) { continue; }
            $events[] = [
                'id' => $c->id, 'name' => $c->details->name, 'kind' => $kind, 'date' => $date->value,
                'lead' => $c->details->reminders ? $c->details->leadDays->due($date, $today) : null,
                // The key marks sent reminders, its format must stay stable.
                'key' => implode(':', [$c->id, $kind, $date->value, $suffix]),
            ];
        }
        return $events;
    }
}
