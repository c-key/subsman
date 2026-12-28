<?php
declare(strict_types=1);
namespace SubsMan\Infrastructure\Persistence;

use SubsMan\Application\Port\PaymentRepository;

final readonly class SqlitePaymentRepository implements PaymentRepository
{
    public function __construct(private SqlStatements $sql) {}

    #[\Override]
    public function of(string $contractId): array
    {
        $payments = [];
        foreach ($this->sql->execute('payments/for-contract', [$contractId]) as $row) { $payments[] = PaymentMapper::fromRow($row); }
        return $payments;
    }

    #[\Override]
    public function all(): array
    {
        $payments = [];
        foreach ($this->sql->execute('payments/all') as $row) {
            $payments[$row['contract_id']][] = PaymentMapper::fromRow($row);
        }
        return $payments;
    }
}
