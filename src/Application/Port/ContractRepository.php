<?php
declare(strict_types=1);
namespace SubsMan\Application\Port;

use SubsMan\Domain\Contract;

interface ContractRepository
{
    public function get(string $id): ?Contract;
    public function save(Contract $contract): void;
}
