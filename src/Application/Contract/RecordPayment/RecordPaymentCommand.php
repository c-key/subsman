<?php
declare(strict_types=1);
namespace SubsMan\Application\Contract\RecordPayment;

use SubsMan\Domain\PaymentStatus;
use SubsMan\Domain\ValueObject\{Day, Money};

/** Amount and covered period default to the terms valid on the due date. */
final readonly class RecordPaymentCommand
{
    public function __construct(
        public string $contractId,
        public int $revision,
        public Day $due,
        public PaymentStatus $status = PaymentStatus::Paid,
        public ?Money $amount = null,
        public ?Day $coveredUntil = null,
        public ?Day $paidOn = null,
        public string $note = '',
    ) {}
}
