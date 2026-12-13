<?php
declare(strict_types=1);
namespace Vertragsplaner\Application\Port;

use Vertragsplaner\Domain\Contract;

interface ContractRepository
{
    public function get(string $id): ?Contract;
    public function save(Contract $contract): void;
}
