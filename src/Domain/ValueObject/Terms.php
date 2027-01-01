<?php
declare(strict_types=1);
namespace SubsMan\Domain\ValueObject;

use SubsMan\Domain\Exception\InvalidValue;

/** Provider, plan and price from a given day on. Without own billing the previous schedule continues. */
final readonly class Terms
{
    public function __construct(
        public Day $from,
        public Money $price,
        public string $tier,
        public string $description,
        public ?Day $decision = null,
        public ?Billing $billing = null,
        public string $provider = '',
    ) {
        if (mb_strlen($provider) > Labels::MAX_LENGTH) { throw new InvalidValue('provider', 'Text zu lang.'); }
        if (mb_strlen($tier) > 160) { throw new InvalidValue('tier', 'Text zu lang.'); }
        if (mb_strlen($description) > 4000) { throw new InvalidValue('description', 'Text zu lang.'); }
        if ($decision && $from->isBefore($decision)) { throw new InvalidValue('decision', 'Entscheidungsfrist nach Wirksamkeit.'); }
        if ($billing && $billing->first->isBefore($from)) { throw new InvalidValue('billingFrom', 'Zahlung vor Wirksamkeit.'); }
    }
}
