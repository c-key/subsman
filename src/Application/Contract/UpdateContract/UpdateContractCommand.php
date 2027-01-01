<?php
declare(strict_types=1);
namespace SubsMan\Application\Contract\UpdateContract;

use SubsMan\Domain\ContractDetails;
use SubsMan\Domain\ValueObject\Day;

final readonly class UpdateContractCommand
{
    public function __construct(
        public string $contractId,
        public int $revision,
        public ContractDetails $details,
        public ?Day $trackedFrom = null,
    ) {}
}
