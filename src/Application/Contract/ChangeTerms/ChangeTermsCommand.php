<?php
declare(strict_types=1);
namespace SubsMan\Application\Contract\ChangeTerms;

use SubsMan\Domain\ValueObject\Terms;

final readonly class ChangeTermsCommand
{
    public function __construct(
        public string $contractId,
        public int $revision,
        public Terms $terms,
        public bool $correct = false,
    ) {}
}
