<?php
declare(strict_types=1);
namespace SubsMan\Application\Contract\DeleteContract;

use SubsMan\Application\Contract\ContractLoader;
use SubsMan\Application\Port\ContractRepository;

final readonly class DeleteContractHandler
{
    public function __construct(private ContractRepository $contracts) {}

    public function handle(DeleteContractCommand $command): void
    {
        $this->contracts->delete(ContractLoader::forUpdate($this->contracts, $command->contractId, $command->revision));
    }
}
