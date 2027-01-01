<?php
declare(strict_types=1);
namespace SubsMan\Application\Contract\RecordCancellation;

use SubsMan\Domain\ValueObject\{Cancellation, Day};

final readonly class RecordCancellationCommand
{
    /** @param ?Day $ends last day of the contract, only used with a confirmation */
    public function __construct(public string $contractId, public int $revision, public Cancellation $cancellation, public ?Day $ends) {}
}
