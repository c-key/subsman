<?php
declare(strict_types=1);
namespace SubsMan\Application\Contract\UpdateContract;

use SubsMan\Application\Contract\{ContractLoader, PaymentLedger};
use SubsMan\Application\Port\{ContractRepository, PaymentRepository};
use SubsMan\Domain\ValueObject\Day;

final readonly class UpdateContractHandler
{
    public function __construct(private ContractRepository $contracts, private PaymentRepository $payments, private Day $today) {}

    public function handle(UpdateContractCommand $command): void
    {
        $contract = ContractLoader::forUpdate($this->contracts, $command->contractId, $command->revision);
        $before = $contract->details;
        $assumed = (new PaymentLedger($contract, $this->payments->of($contract->id), $this->today))->assumed();
        $contract->changeDetails($command->details, $command->trackedFrom);
        // Assumed payments are derived. Store them before a new schedule or manual tracking would change the past.
        $keep = $before->tracking !== $contract->details->tracking || $before->billing != $contract->details->billing;
        $this->contracts->save($contract, ...($keep ? $assumed : []));
    }
}
