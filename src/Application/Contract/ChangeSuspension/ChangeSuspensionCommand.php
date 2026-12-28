<?php
declare(strict_types=1);
namespace SubsMan\Application\Contract\ChangeSuspension;

final readonly class ChangeSuspensionCommand
{
    public function __construct(public string $contractId, public int $revision, public bool $suspend) {}
}
