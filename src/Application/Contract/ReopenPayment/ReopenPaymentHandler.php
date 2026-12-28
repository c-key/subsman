<?php
declare(strict_types=1);
namespace SubsMan\Application\Contract\ReopenPayment;

use SubsMan\Application\Contract\ContractLoader;
use SubsMan\Application\Port\ContractRepository;

final readonly class ReopenPaymentHandler
{
    public function __construct(private ContractRepository $contracts) {}

    public function handle(ReopenPaymentCommand $command): void
    {
        $contract = ContractLoader::forUpdate($this->contracts, $command->contractId, $command->revision);
        $this->contracts->removePayment($contract, $command->due);
    }
}
