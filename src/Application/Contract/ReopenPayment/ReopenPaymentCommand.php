<?php
declare(strict_types=1);
namespace SubsMan\Application\Contract\ReopenPayment;

use SubsMan\Domain\ValueObject\Day;

final readonly class ReopenPaymentCommand
{
    public function __construct(public string $contractId, public int $revision, public Day $due) {}
}
