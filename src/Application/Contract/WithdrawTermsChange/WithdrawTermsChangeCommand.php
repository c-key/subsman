<?php
declare(strict_types=1);
namespace SubsMan\Application\Contract\WithdrawTermsChange;

use SubsMan\Domain\ValueObject\Day;

final readonly class WithdrawTermsChangeCommand
{
    public function __construct(
        public string $contractId,
        public int $revision,
        public Day $effectiveFrom,
    ) {}
}
