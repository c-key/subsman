<?php
declare(strict_types=1);
namespace SubsMan\Application\Contract\WithdrawCancellation;

use SubsMan\Application\Contract\ContractLoader;
use SubsMan\Application\Port\ContractRepository;

final readonly class WithdrawCancellationHandler
{
    public function __construct(private ContractRepository $contracts) {}

    public function handle(WithdrawCancellationCommand $command): void
    {
        $contract = ContractLoader::forUpdate($this->contracts, $command->contractId, $command->revision);
        $contract->withdrawCancellation();
        $this->contracts->save($contract);
    }
}
