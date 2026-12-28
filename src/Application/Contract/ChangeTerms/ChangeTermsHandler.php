<?php
declare(strict_types=1);
namespace SubsMan\Application\Contract\ChangeTerms;

use SubsMan\Application\Contract\ContractLoader;
use SubsMan\Application\Port\ContractRepository;

final readonly class ChangeTermsHandler
{
    public function __construct(private ContractRepository $contracts) {}

    public function handle(ChangeTermsCommand $command): void
    {
        $contract = ContractLoader::forUpdate($this->contracts, $command->contractId, $command->revision);
        $contract->schedule($command->terms, $command->correct);
        $this->contracts->save($contract);
    }
}
