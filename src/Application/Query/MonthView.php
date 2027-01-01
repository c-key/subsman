<?php
declare(strict_types=1);
namespace SubsMan\Application\Query;

use SubsMan\Application\Contract\PaymentLedger;
use SubsMan\Application\Port\{ContractRepository, PaymentRepository};
use SubsMan\Domain\{Contract, Payment};
use SubsMan\Domain\ValueObject\{Day, Money};

/** Read side for the calendar: every date of a period, also in the past. */
final readonly class MonthView
{
    public function __construct(private ContractRepository $contracts, private PaymentRepository $payments) {}

    /**
     * `state` is paid, skipped or open, and null for planned payments, payments before tracking began and deadlines.
     * @return list<array{id:string,name:string,kind:string,date:string,key:string,state:?string,minor:?int,currency:?string}>
     */
    public function events(Day $from, Day $to, Day $today): array
    {
        $recorded = $this->payments->all();
        $events = [];
        foreach ($this->contracts->all() as $contract) {
            array_push($events, ...self::payments($contract, $recorded[$contract->id] ?? [], $from, $to, $today), ...self::dates($contract, $from, $to));
        }
        usort($events, static fn(array $a, array $b): int => [$a['date'], $a['name'], $a['key']] <=> [$b['date'], $b['name'], $b['key']]);
        return $events;
    }

    /**
     * @param list<Payment> $recorded
     * @return list<array{id:string,name:string,kind:string,date:string,key:string,state:?string,minor:?int,currency:?string}>
     */
    private static function payments(Contract $contract, array $recorded, Day $from, Day $to, Day $today): array
    {
        $ledger = new PaymentLedger($contract, $recorded, $today);
        $found = [];
        foreach ($contract->payments($from, $to) as $due) { $found[$due->due->value] = [$due->due, null, $due->price]; }
        foreach ($ledger->open() as $due) { $found[$due->due->value] = [$due->due, 'open', $due->price]; }
        foreach ($ledger->settled() as $payment) { $found[$payment->due->value] = [$payment->due, $payment->status->value, $payment->amount]; }
        $events = [];
        foreach ($found as [$day, $state, $amount]) {
            if (self::within($day, $from, $to)) { $events[] = self::event($contract, 'Zahlung', $day, '', $state, $amount); }
        }
        return $events;
    }

    /** @return list<array{id:string,name:string,kind:string,date:string,key:string,state:?string,minor:?int,currency:?string}> */
    private static function dates(Contract $contract, Day $from, Day $to): array
    {
        $events = [];
        foreach (self::repeated($contract->nextDeadline(...), $from, $to) as $day) { $events[] = self::event($contract, 'Kündigungsfrist', $day); }
        foreach (self::repeated($contract->nextRenewal(...), $from, $to) as $day) { $events[] = self::event($contract, 'Verlängerung', $day); }
        foreach ($contract->conditions() as $terms) {
            if ($terms->from->value !== $contract->start->value && self::within($terms->from, $from, $to)) { $events[] = self::event($contract, 'Tarifänderung', $terms->from); }
            if ($terms->decision && self::within($terms->decision, $from, $to)) { $events[] = self::event($contract, 'Entscheidungsfrist', $terms->decision, $terms->from->value); }
        }
        return $events;
    }

    /**
     * @param \Closure(Day): ?Day $next first date on or after the given day
     * @return \Generator<int, Day>
     */
    private static function repeated(\Closure $next, Day $from, Day $to): \Generator
    {
        for ($day = $next($from); $day && !$to->isBefore($day); $day = $next($day->plusDays(1))) { yield $day; }
    }

    private static function within(Day $day, Day $from, Day $to): bool { return !$day->isBefore($from) && !$to->isBefore($day); }

    /** @return array{id:string,name:string,kind:string,date:string,key:string,state:?string,minor:?int,currency:?string} */
    private static function event(Contract $contract, string $kind, Day $day, string $suffix = '', ?string $state = null, ?Money $amount = null): array
    {
        return [
            'id' => $contract->id, 'name' => $contract->details->name, 'kind' => $kind, 'date' => $day->value,
            'key' => implode(':', [$contract->id, $kind, $day->value, $suffix]),
            'state' => $state, 'minor' => $amount?->minor, 'currency' => $amount?->currency,
        ];
    }
}
