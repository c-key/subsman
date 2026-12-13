<?php
declare(strict_types=1);
namespace SubsMan\Application\Port;

use SubsMan\Domain\ValueObject\Day;

interface ContractReadModel
{
    public function overview(Day $today): array;
    public function agenda(Day $today): array;
}
