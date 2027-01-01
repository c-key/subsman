<?php
declare(strict_types=1);
namespace SubsMan\Application\Contract\CreateContract;

use SubsMan\Application\Port\ContractRepository;
use SubsMan\Domain\Contract;
use SubsMan\Domain\ValueObject\Day;

final readonly class CreateContractHandler
{
    public function __construct(private ContractRepository $contracts, private Day $today) {}

    public function handle(CreateContractCommand $command): string
    {
        $contract = new Contract(bin2hex(random_bytes(16)), $command->initialTerms->from, $command->details, $command->trackedFrom ?? $this->today);
        $contract->schedule($command->initialTerms);
        $this->contracts->save($contract);
        return $contract->id;
    }
}
