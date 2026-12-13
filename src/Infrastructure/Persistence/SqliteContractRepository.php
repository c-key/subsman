<?php
declare(strict_types=1);
namespace SubsMan\Infrastructure\Persistence;

use SubsMan\Application\Exception\Conflict;
use SubsMan\Application\Port\ContractRepository;
use SubsMan\Domain\Contract;

final readonly class SqliteContractRepository implements ContractRepository
{
    public function __construct(private SqlStatements $sql) {}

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

    public function save(Contract $contract): void
    {
        $this->sql->transaction(function () use ($contract): void {
            $values = ContractMapper::parameters($contract);
            if ($contract->revision === 0) {
                $this->sql->execute('contracts/insert', $values);
            } else {
                $values[] = $contract->revision;
                if ($this->sql->execute('contracts/update', $values)->rowCount() !== 1) {
                    throw new Conflict('Vertrag inzwischen geändert.');
                }
                $this->sql->execute('contracts/clear-terms', [$contract->id]);
            }
            $insert = $this->sql->prepare('contracts/insert-terms');
            foreach ($contract->conditions() as $terms) {
                $insert->execute(TermsMapper::parameters($contract->id, $terms));
            }
        });
    }
}
