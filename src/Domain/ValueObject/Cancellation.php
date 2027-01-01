<?php
declare(strict_types=1);
namespace SubsMan\Domain\ValueObject;

use SubsMan\Domain\Exception\InvalidValue;

/** A cancellation sent to the provider. The confirmed last day is the end of the contract. */
final readonly class Cancellation
{
    public function __construct(public Day $sentOn, public ?Day $confirmedOn = null)
    {
        if ($confirmedOn?->isBefore($sentOn)) { throw new InvalidValue('confirmedOn', 'Bestätigung vor der Kündigung.'); }
    }
}
