<?php
declare(strict_types=1);
namespace SubsMan\Infrastructure\Persistence;

use SubsMan\Application\Exception\Conflict;
use SubsMan\Application\Port\ContractRepository;
use SubsMan\Domain\{Contract, Payment};
use SubsMan\Domain\ValueObject\Day;

final readonly class SqliteContractRepository implements ContractRepository
{
    public function __construct(private SqlStatements $sql) {}

    #[\Override]
    public function get(string $id): ?Contract
    {
        return $this->sql->transaction(function () use ($id): ?Contract {
            $row = $this->sql->execute('contracts/get', [$id])->fetch();
            if (!$row) { return null; }
            $contract = ContractMapper::fromRow($row);
            foreach ($this->sql->execute('contracts/terms', [$id]) as $terms) {
                $contract->schedule(TermsMapper::fromRow($terms));
            }
            return $contract;
        });
    }

    #[\Override]
    public function all(): array
    {
        return $this->sql->transaction(function (): array {
            $contracts = [];
            foreach ($this->sql->execute('contracts/all') as $row) { $contracts[$row['id']] = ContractMapper::fromRow($row); }
            foreach ($this->sql->execute('contracts/all-terms') as $row) {
                $contracts[$row['contract_id']]->schedule(TermsMapper::fromRow($row));
            }
            return array_values($contracts);
        });
    }

    #[\Override]
    public function save(Contract $contract, Payment ...$payments): void
    {
        $this->sql->transaction(function () use ($contract, $payments): void {
            $this->write($contract);
            $insert = $this->sql->prepare('payments/put');
            foreach ($payments as $payment) { $insert->execute(PaymentMapper::parameters($payment)); }
        });
    }

    #[\Override]
    public function removePayment(Contract $contract, Day $due): void
    {
        $this->sql->transaction(function () use ($contract, $due): void {
            $this->write($contract);
            $this->sql->execute('payments/delete', [$contract->id, $due->value]);
        });
    }

    #[\Override]
    public function delete(Contract $contract): void
    {
        $this->sql->transaction(function () use ($contract): void {
            $this->expectOne($this->sql->execute('contracts/delete', [$contract->id, $contract->revision]));
            $this->sql->execute('reminders/forget', [$contract->id]);
        });
    }

    private function write(Contract $contract): void
    {
        $values = ContractMapper::parameters($contract);
        if ($contract->revision === 0) {
            $this->sql->execute('contracts/insert', $values);
        } else {
            $this->expectOne($this->sql->execute('contracts/update', $values + ['revision' => $contract->revision]));
            $this->sql->execute('contracts/clear-terms', [$contract->id]);
            $this->sql->execute('contracts/clear-tags', [$contract->id]);
        }
        $insert = $this->sql->prepare('contracts/insert-terms');
        foreach ($contract->conditions() as $terms) {
            $insert->execute(TermsMapper::parameters($contract->id, $terms));
        }
        $tag = $this->sql->prepare('contracts/insert-tag');
        foreach ($contract->details->labels->tags as $name) { $tag->execute([$contract->id, $name]); }
        $this->sql->execute('labels/remember', ['id' => $contract->id]);
    }

    private function expectOne(\PDOStatement $statement): void
    {
        if ($statement->rowCount() !== 1) { throw new Conflict('Vertrag inzwischen geändert.'); }
    }
}
