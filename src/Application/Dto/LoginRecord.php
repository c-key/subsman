<?php
declare(strict_types=1);
namespace SubsMan\Application\Dto;

final readonly class LoginRecord
{
    public function __construct(public string $id, public string $hash, public bool $blocked = false) {}
}
