<?php
declare(strict_types=1);
namespace SubsMan\Domain\ValueObject;

/** Terms together with the days and the payment schedule they apply to. */
final readonly class TermsPeriod
{
    public function __construct(public Terms $terms, public ?Day $until, public ?Billing $billing) {}
}
