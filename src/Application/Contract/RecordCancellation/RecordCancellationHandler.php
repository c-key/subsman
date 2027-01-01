<?php
declare(strict_types=1);
namespace SubsMan\Application\Contract\RecordCancellation;

use SubsMan\Application\Contract\ContractLoader;
use SubsMan\Application\Port\ContractRepository;
use SubsMan\Domain\ValueObject\Day;

final readonly class RecordCancellationHandler
{
    public function __construct(private ContractRepository $contracts, private Day $today) {}

    public function handle(RecordCancellationCommand $command): void
    {
        $contract = ContractLoader::forUpdate($this->contracts, $command->contractId, $command->revision);
        $contract->cancel($command->cancellation, $command->ends, $this->today);
        $this->contracts->save($contract);
    }
}
