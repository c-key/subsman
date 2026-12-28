<?php
declare(strict_types=1);
namespace SubsMan\Application\Contract\CreateContract;

use SubsMan\Application\Contract\ContractDetails;
use SubsMan\Domain\ValueObject\Terms;

final readonly class CreateContractCommand
{
    public function __construct(public ContractDetails $details, public Terms $initialTerms) {}
}
