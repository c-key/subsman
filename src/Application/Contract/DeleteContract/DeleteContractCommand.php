<?php
declare(strict_types=1);
namespace SubsMan\Application\Contract\DeleteContract;

final readonly class DeleteContractCommand
{
    public function __construct(public string $contractId, public int $revision) {}
}
