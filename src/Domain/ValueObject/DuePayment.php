<?php
declare(strict_types=1);
namespace SubsMan\Domain\ValueObject;

final readonly class DuePayment
{
    public function __construct(public Day $due, public Money $price, public string $tier, public ?Day $coveredUntil) {}
}
