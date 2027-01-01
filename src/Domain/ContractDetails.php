<?php
declare(strict_types=1);
namespace SubsMan\Domain;

use SubsMan\Domain\Exception\InvalidValue;
use SubsMan\Domain\ValueObject\{Billing, Day, Labels, Renewal};

/** Everything the user may edit without touching the history of terms. */
final readonly class ContractDetails
{
    public function __construct(
        public string $name,
        public ?Billing $billing = null,
        public Renewal $renewal = new Renewal(),
        public ?Day $ends = null,
        public int $leadDays = 14,
        public bool $reminders = true,
        public PaymentTracking $tracking = PaymentTracking::Manual,
        public Labels $labels = new Labels(),
    ) {
        if (trim($name) === '' || mb_strlen($name) > 180) { throw new InvalidValue('name'); }
        if ($leadDays < 0 || $leadDays > 365) { throw new InvalidValue('leadDays'); }
    }

    public function endingOn(Day $ends): self
    {
        return new self($this->name, $this->billing, $this->renewal, $ends, $this->leadDays, $this->reminders, $this->tracking, $this->labels);
    }

    public function assertFitsStart(Day $start): void
    {
        if ($this->ends?->isBefore($start)) { throw new InvalidValue('ends', 'Ende vor Beginn.'); }
        if ($this->billing?->first->isBefore($start)) { throw new InvalidValue('payment', 'Zahlung vor Beginn.'); }
        if ($this->renewal->date?->isBefore($start)) { throw new InvalidValue('renewal', 'Verlängerung vor Beginn.'); }
    }
}
