<?php
declare(strict_types=1);
namespace SubsMan\Domain;

use SubsMan\Domain\Exception\InvalidValue;
use SubsMan\Domain\ValueObject\{Cancellation, Day, DuePayment, Terms, TermsPeriod};

final class Contract
{
    /** @var array<string, Terms> keyed and ordered by start date */
    private array $terms = [];

    /** @param Day $trackedFrom payments due earlier are never reported as open */
    public function __construct(
        public readonly string $id,
        public readonly Day $start,
        public private(set) ContractDetails $details,
        public private(set) Day $trackedFrom,
        public private(set) ?Day $suspendedOn = null,
        public readonly int $revision = 0,
        public private(set) ?Cancellation $cancellation = null,
    ) {
        if (!preg_match('/\A[a-f0-9]{32}\z/', $id)) { throw new \InvalidArgumentException('Ungültige Vertrags-ID.'); }
        $details->assertFitsStart($start);
    }

    public function changeDetails(ContractDetails $details, ?Day $trackedFrom = null): void
    {
        $details->assertFitsStart($this->start);
        $last = array_key_last($this->terms);
        if ($details->ends && $last !== null && $details->ends->value < $last) {
            throw new InvalidValue('ends', 'Es gibt Konditionen nach diesem Vertragsende.');
        }
        $this->details = $details;
        $this->trackedFrom = $trackedFrom ?? $this->trackedFrom;
    }

    public function schedule(Terms $terms, bool $correct = false): void
    {
        $date = $terms->from->value;
        if ($terms->from->isBefore($this->start) || $this->details->ends?->isBefore($terms->from) || (!$this->terms && $date !== $this->start->value)) {
            throw new InvalidValue('from', 'Konditionen liegen außerhalb der Laufzeit oder fehlen zu Vertragsbeginn.');
        }
        if (isset($this->terms[$date]) !== $correct) {
            throw new \DomainException($correct ? 'Keine Konditionen für dieses Datum.' : 'Für dieses Datum gibt es bereits Konditionen.');
        }
        $this->terms[$date] = $terms;
        ksort($this->terms);
    }

    public function withdrawScheduledTerms(Day $from, Day $today): void
    {
        if ($from->value <= $today->value || $from->value === $this->start->value) {
            throw new \DomainException('Nur zukünftige Tarifänderungen können zurückgezogen werden.');
        }
        if (!isset($this->terms[$from->value])) {
            throw new \DomainException('Für dieses Datum ist keine Tarifänderung geplant.');
        }
        unset($this->terms[$from->value]);
    }

    public function suspend(Day $today): void
    {
        if ($this->suspendedOn || $this->hasEnded($today)) { throw new \DomainException('Vertrag ist bereits pausiert oder beendet.'); }
        $this->suspendedOn = $today;
    }

    /** @return list<DuePayment> payments that did not happen because of the pause */
    public function resume(Day $today): array
    {
        $since = $this->suspendedOn ?? throw new \DomainException('Vertrag ist nicht pausiert.');
        $this->suspendedOn = null;
        return $since->isBefore($today) ? iterator_to_array($this->payments($since, $today->minus(1)), false) : [];
    }

    /**
     * Records the cancellation or its confirmation. With a confirmation the contract ends on the confirmed day.
     */
    public function cancel(Cancellation $cancellation, ?Day $ends, Day $today): void
    {
        if ($today->isBefore($cancellation->sentOn)) { throw new InvalidValue('sentOn', 'Kündigung in der Zukunft.'); }
        if ($cancellation->confirmedOn) {
            if ($today->isBefore($cancellation->confirmedOn)) { throw new InvalidValue('confirmedOn', 'Bestätigung in der Zukunft.'); }
            $this->changeDetails($this->details->endingOn($ends ?? throw new InvalidValue('ends', 'Bestätigtes Vertragsende fehlt.')));
        }
        $this->cancellation = $cancellation;
    }

    /** The end of the contract stays, it may have been agreed independently. */
    public function withdrawCancellation(): void
    {
        if (!$this->cancellation) { throw new \DomainException('Es ist keine Kündigung eingetragen.'); }
        $this->cancellation = null;
    }

    public function hasEnded(Day $today): bool { return (bool)$this->details->ends?->isBefore($today); }

    /** @return list<Terms> */
    public function conditions(): array { return array_values($this->terms); }

    /** @return list<TermsPeriod> */
    public function periods(): array
    {
        $periods = [];
        $billing = $this->details->billing;
        $conditions = $this->conditions();
        foreach ($conditions as $index => $terms) {
            $billing = $terms->billing ?? $billing;
            $next = $conditions[$index + 1] ?? null;
            $periods[] = new TermsPeriod($terms, $next ? $next->from->minus(1) : $this->details->ends, $billing);
        }
        return $periods;
    }

    public function periodOn(Day $day): ?TermsPeriod
    {
        return array_find($this->periods(), static fn(TermsPeriod $p): bool =>
            !$day->isBefore($p->terms->from) && !$p->until?->isBefore($day));
    }

    /** @return \Generator<int, DuePayment> unbounded for running contracts without $to */
    public function payments(Day $from, ?Day $to = null): \Generator
    {
        foreach ($this->periods() as $period) {
            if (!$period->billing) { continue; }
            $lower = $from->isBefore($period->terms->from) ? $period->terms->from : $from;
            foreach ($period->billing->dueFrom($lower) as $due) {
                if ($period->until?->isBefore($due)) { break; }
                if ($to?->isBefore($due) || ($this->suspendedOn && !$due->isBefore($this->suspendedOn))) { return; }
                yield new DuePayment($due, $period->terms->price, $period->terms->tier, $period->billing->coveredUntil($due));
            }
        }
    }

    public function nextPayment(Day $today): ?Day
    {
        foreach ($this->payments($today) as $payment) { return $payment->due; }
        return null;
    }

    public function nextRenewal(Day $today): ?Day { return $this->beforeEnd($this->details->renewal->next($today)); }

    /** There is nothing left to do once the cancellation has been sent. */
    public function nextDeadline(Day $today): ?Day
    {
        $deadline = $this->beforeEnd($this->details->renewal->nextDeadline($today));
        return $deadline && $this->cancellation && !$deadline->isBefore($this->cancellation->sentOn) ? null : $deadline;
    }

    /** Last day of the contract if it is cancelled today or on the recorded day. Null if no notice period is known. */
    public function earliestEnd(Day $today): ?Day
    {
        return $this->beforeEnd($this->details->renewal->earliestEnd($this->cancellation->sentOn ?? $today));
    }

    private function beforeEnd(?Day $day): ?Day
    {
        return $day && !$this->details->ends?->isBefore($day) ? $day : null;
    }

    /** Recurring cost per year in minor units; null while nothing recurring is charged. */
    public function yearlyMinor(Day $today): ?int
    {
        if ($this->suspendedOn && !$today->isBefore($this->suspendedOn)) { return null; }
        $period = $this->periodOn($today);
        $cycle = $period?->billing?->cycle;
        return $period && $cycle ? (int)round((float)$period->terms->price->minor * $cycle->timesPerYear()) : null;
    }
}
