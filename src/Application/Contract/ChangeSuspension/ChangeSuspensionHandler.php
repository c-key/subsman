<?php
declare(strict_types=1);
namespace SubsMan\Application\Contract\ChangeSuspension;

use SubsMan\Application\Contract\{ContractLoader, PaymentLedger};
use SubsMan\Application\Port\{ContractRepository, PaymentRepository};
use SubsMan\Domain\{Contract, Payment};
use SubsMan\Domain\ValueObject\{Day, DuePayment};

final readonly class ChangeSuspensionHandler
{
    public function __construct(private ContractRepository $contracts, private PaymentRepository $payments, private Day $today) {}

    public function handle(ChangeSuspensionCommand $command): void
    {
        $contract = ContractLoader::forUpdate($this->contracts, $command->contractId, $command->revision);
        if ($command->suspend) {
            $contract->suspend($this->today);
            $this->contracts->save($contract);
            return;
        }
        $this->contracts->save($contract, ...$this->skippedDuringPause($contract));
    }

    /** @return list<Payment> */
    private function skippedDuringPause(Contract $contract): array
    {
        $missed = $contract->resume($this->today);
        $ledger = new PaymentLedger($contract, $this->payments->of($contract->id), $this->today);
        return array_map(static fn(DuePayment $due): Payment => Payment::skipped($contract->id, $due), $ledger->without($missed));
    }
}
