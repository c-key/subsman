<?php
declare(strict_types=1);
namespace SubsMan\Application\Contract\UpdateContract;

use SubsMan\Application\Contract\ContractDetails;

final readonly class UpdateContractCommand
{
    public function __construct(public string $contractId, public int $revision, public ContractDetails $details) {}
}
