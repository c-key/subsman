<?php
declare(strict_types=1);
namespace SubsMan\Application\Dto;

final readonly class Account
{
    public function __construct(public string $id, public string $email, public ?string $username = null) {}
}
