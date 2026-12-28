<?php
declare(strict_types=1);
namespace SubsMan\Domain;

use SubsMan\Domain\Exception\InvalidValue;
use SubsMan\Domain\ValueObject\{Day, DuePayment, Money};

/** What happened on a due date. Price and plan are copied, so later corrections do not rewrite confirmed payments. */
final readonly class Payment
{
    public function __construct(
        public string $contractId,
        public Day $due,
        public PaymentStatus $status,
        public Money $amount,
        public string $tier = '',
        public ?Day $coveredUntil = null,
        public ?Day $paidOn = null,
        public string $note = '',
        public bool $automatic = false,
    ) {
        if (mb_strlen($note) > 500) { throw new InvalidValue('note', 'Text zu lang.'); }
        if ($coveredUntil && $coveredUntil->isBefore($due)) { throw new InvalidValue('coveredUntil', 'Zeitraum endet vor Fälligkeit.'); }
    }

    public static function automatic(string $contractId, DuePayment $due): self
    {
        return new self($contractId, $due->due, PaymentStatus::Paid, $due->price, $due->tier, $due->coveredUntil, $due->due, automatic: true);
    }

    public static function skipped(string $contractId, DuePayment $due, string $note = ''): self
    {
        return new self($contractId, $due->due, PaymentStatus::Skipped, $due->price, $due->tier, $due->coveredUntil, note: $note);
    }
}
