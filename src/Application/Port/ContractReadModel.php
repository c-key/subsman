<?php
declare(strict_types=1);
namespace Vertragsplaner\Application\Port;

use Vertragsplaner\Domain\ValueObject\Day;

interface ContractReadModel
{
    public function overview(Day $today): array;
}
