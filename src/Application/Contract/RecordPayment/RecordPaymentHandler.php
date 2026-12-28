<?php
declare(strict_types=1);
namespace SubsMan\Application\Contract\RecordPayment;

use SubsMan\Application\Contract\{ContractLoader, PaymentLedger};
use SubsMan\Application\Port\{ContractRepository, PaymentRepository};
use SubsMan\Domain\{Payment, PaymentStatus};
use SubsMan\Domain\Exception\InvalidValue;
use SubsMan\Domain\ValueObject\Day;

final readonly class RecordPaymentHandler
{
    public function __construct(private ContractRepository $contracts, private PaymentRepository $payments, private Day $today) {}

    public function handle(RecordPaymentCommand $command): void
    {
        $contract = ContractLoader::forUpdate($this->contracts, $command->contractId, $command->revision);
        $due = $this->today->isBefore($command->due) ? null
            : (new PaymentLedger($contract, $this->payments->of($contract->id), $this->today))->dueOn($command->due);
        if (!$due) { throw new InvalidValue('due', 'An diesem Tag ist keine Zahlung fällig.'); }
        $this->contracts->save($contract, new Payment(
            $contract->id, $due->due, $command->status, $command->amount ?? $due->price, $due->tier,
            $command->coveredUntil ?? $due->coveredUntil,
            $command->status === PaymentStatus::Paid ? $command->paidOn ?? $due->due : null,
            $command->note,
        ));
    }
}
