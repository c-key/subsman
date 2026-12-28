<?php
declare(strict_types=1);
namespace SubsMan\Application\Contract;

use SubsMan\Domain\Contract;
use SubsMan\Domain\ValueObject\Day;

final readonly class ContractDetails
{
    public function __construct(
        public string $name,
        public ?Day $payment = null,
        public ?int $paymentMonths = null,
        public ?Day $renewal = null,
        public ?Day $cancelBy = null,
        public ?Day $ends = null,
        public int $leadDays = 14,
    ) {}

    public function build(string $id, Day $start, int $revision): Contract
    {
        return new Contract($id, $this->name, $start, $this->payment, $this->paymentMonths,
            $this->renewal, $this->cancelBy, $this->ends, $this->leadDays, $revision);
    }
}
