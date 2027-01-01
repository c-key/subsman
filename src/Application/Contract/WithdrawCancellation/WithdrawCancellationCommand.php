<?php
declare(strict_types=1);
namespace SubsMan\Application\Contract\WithdrawCancellation;

final readonly class WithdrawCancellationCommand
{
    public function __construct(public string $contractId, public int $revision) {}
}
