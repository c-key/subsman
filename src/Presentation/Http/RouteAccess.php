<?php
declare(strict_types=1);
namespace SubsMan\Presentation\Http;

use SubsMan\Application\Access\Role;

/** Decides which routes a role may use. Everything not listed needs an editor and the own contracts. */
final class RouteAccess
{
    /** Concern only the signed-in account itself. */
    private const array SELF = ['GET /account', 'PUT /preferences', 'PUT /reminders', 'PUT /channel'];
    private const array READ = ['contracts', 'statistics', 'agenda', 'calendar'];
    private const array ADMIN = ['users', 'invitations'];

    /** @param bool $shared whether the request names contracts of another account that shares them */
    public static function allows(Role $role, string $method, string $path, bool $shared): bool
    {
        $area = explode('/', $path)[1] ?? '';
        return match (true) {
            in_array("$method $path", self::SELF, true) => true,
            in_array($area, self::ADMIN, true) => $role === Role::Admin,
            $shared => $method === 'GET' && in_array($area, self::READ, true),
            default => $role !== Role::Viewer,
        };
    }
}
