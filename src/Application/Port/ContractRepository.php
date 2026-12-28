<?php
declare(strict_types=1);
namespace SubsMan\Application\Port;

use SubsMan\Domain\{Contract, Payment};
use SubsMan\Domain\ValueObject\Day;

/** Every write checks the loaded revision and raises it, including payment changes. */
interface ContractRepository
{
    public function get(string $id): ?Contract;
    /** @return list<Contract> ordered by name */
    public function all(): array;
    public function save(Contract $contract, Payment ...$payments): void;
    public function removePayment(Contract $contract, Day $due): void;
    public function delete(Contract $contract): void;
}
