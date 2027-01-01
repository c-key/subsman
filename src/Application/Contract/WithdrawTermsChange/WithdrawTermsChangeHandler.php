<?php
declare(strict_types=1);
namespace SubsMan\Application\Contract\WithdrawTermsChange;

use SubsMan\Application\Contract\ContractLoader;
use SubsMan\Application\Port\ContractRepository;
use SubsMan\Domain\ValueObject\Day;

final readonly class WithdrawTermsChangeHandler
{
    public function __construct(private ContractRepository $contracts, private Day $today) {}

    public function handle(WithdrawTermsChangeCommand $command): void
    {
        $contract = ContractLoader::forUpdate($this->contracts, $command->contractId, $command->revision);
        $contract->withdrawScheduledTerms($command->effectiveFrom, $this->today);
        $this->contracts->save($contract);
    }
}
