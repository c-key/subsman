<?php
declare(strict_types=1);
namespace SubsMan\Application\Contract\CreateContract;

use SubsMan\Domain\ContractDetails;
use SubsMan\Domain\ValueObject\{Day, Terms};

/** The contract starts on the day of its initial terms. */
final readonly class CreateContractCommand
{
    public function __construct(public ContractDetails $details, public Terms $initialTerms, public ?Day $trackedFrom = null) {}
}
