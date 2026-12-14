<?php
declare(strict_types=1);
namespace SubsMan\Application\Contract\WithdrawTermsChange;

use SubsMan\Application\Exception\{Conflict, NotFound};
use SubsMan\Application\Port\ContractRepository;
use SubsMan\Domain\ValueObject\Day;

final readonly class WithdrawTermsChangeHandler
{
    public function __construct(private ContractRepository $contracts, private Day $today) {}

    public function handle(WithdrawTermsChangeCommand $command): void
    {
        $contract = $this->contracts->get($command->contractId)
            ?? throw new NotFound('Vertrag nicht gefunden.');
        if ($command->revision !== $contract->revision) {
            throw new Conflict('Vertrag inzwischen geändert. Bitte neu laden.');
        }
        $contract->withdrawScheduledTerms($command->effectiveFrom, $this->today);
        $this->contracts->save($contract);
    }
}
