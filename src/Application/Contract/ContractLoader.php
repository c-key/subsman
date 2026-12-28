<?php
declare(strict_types=1);
namespace SubsMan\Application\Contract;

use SubsMan\Application\Exception\{Conflict, NotFound};
use SubsMan\Application\Port\ContractRepository;
use SubsMan\Domain\Contract;

final class ContractLoader
{
    public static function forUpdate(ContractRepository $contracts, string $id, int $revision): Contract
    {
        $contract = $contracts->get($id) ?? throw new NotFound('Vertrag nicht gefunden.');
        if ($contract->revision !== $revision) {
            throw new Conflict('Vertrag inzwischen geändert. Bitte neu laden.');
        }
        return $contract;
    }
}
