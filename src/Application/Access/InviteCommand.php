<?php
declare(strict_types=1);
namespace SubsMan\Application\Access;

use SubsMan\Domain\Exception\InvalidValue;

final readonly class InviteCommand
{
    public const array DAYS = [1, 7, 30];

    public function __construct(public string $adminId, public string $name, public Role $role, public int $days, public bool $share)
    {
        if ($name === '' || mb_strlen($name) > 80) { throw new InvalidValue('name'); }
        if (!in_array($days, self::DAYS, true)) { throw new InvalidValue('days'); }
    }
}
