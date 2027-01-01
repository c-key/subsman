<?php
declare(strict_types=1);
namespace SubsMan\Application\Port;

use SubsMan\Domain\Payment;

interface PaymentRepository
{
    /** @return list<Payment> */
    public function of(string $contractId): array;
    /** @return array<string, list<Payment>> keyed by contract */
    public function all(): array;
}
