<?php
declare(strict_types=1);
namespace SubsMan\Application\Contract;

use SubsMan\Domain\{Contract, Payment, PaymentTracking};
use SubsMan\Domain\ValueObject\{Day, DuePayment};

/** Compares the due dates of a contract with the recorded payments. */
final readonly class PaymentLedger
{
    /** @var array<string, Payment> */
    private array $recorded;

    /** @param list<Payment> $recorded */
    public function __construct(private Contract $contract, array $recorded, private Day $today)
    {
        $byDay = [];
        foreach ($recorded as $payment) { $byDay[$payment->due->value] = $payment; }
        $this->recorded = $byDay;
    }

    /** @return list<Payment> newest first */
    public function settled(): array
    {
        $payments = $this->recorded;
        foreach ($this->assumed() as $payment) { $payments[$payment->due->value] = $payment; }
        krsort($payments);
        return array_values($payments);
    }

    /** @return list<DuePayment> oldest first */
    public function open(): array
    {
        return $this->isAutomatic() ? [] : $this->unrecorded();
    }

    /** @return list<Payment> payments regarded as paid because of automatic tracking */
    public function assumed(): array
    {
        if (!$this->isAutomatic()) { return []; }
        return array_map(fn(DuePayment $due): Payment => Payment::automatic($this->contract->id, $due), $this->unrecorded());
    }

    public function dueOn(Day $day): ?DuePayment
    {
        foreach ($this->contract->payments($day, $day) as $due) { return $due; }
        $known = $this->recorded[$day->value] ?? null;
        return $known ? new DuePayment($known->due, $known->amount, $known->tier, $known->coveredUntil) : null;
    }

    /**
     * @param list<DuePayment> $dues
     * @return list<DuePayment>
     */
    public function without(array $dues): array
    {
        return array_values(array_filter($dues, fn(DuePayment $due): bool => !isset($this->recorded[$due->due->value])));
    }

    /** @return list<DuePayment> */
    private function unrecorded(): array
    {
        return $this->without(iterator_to_array($this->contract->payments($this->contract->trackedFrom, $this->today), false));
    }

    private function isAutomatic(): bool { return $this->contract->details->tracking === PaymentTracking::Auto; }
}
