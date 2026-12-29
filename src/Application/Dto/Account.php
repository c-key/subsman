<?php
declare(strict_types=1);
namespace SubsMan\Application\Dto;

use SubsMan\Application\Access\Role;

final readonly class Account
{
    public function __construct(
        public string $id,
        public string $email,
        public ?string $username = null,
        public Role $role = Role::Editor,
        public bool $blocked = false,
    ) {}

    public function name(): string { return $this->username ?? $this->email; }

    public function isActiveEditor(): bool { return !$this->blocked && $this->role !== Role::Viewer; }
}
