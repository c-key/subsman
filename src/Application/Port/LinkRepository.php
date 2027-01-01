<?php
declare(strict_types=1);
namespace SubsMan\Application\Port;

use SubsMan\Application\Access\Link;

interface LinkRepository
{
    public function add(Link $link): void;
    /** Null for unknown and expired links and invitations of accounts that are no longer admins. */
    public function find(string $hash, int $now): ?Link;
    /** @return list<Link> */
    public function invitations(int $now): array;
    public function withdraw(string $hash): void;
    /**
     * Removes the link and runs the work, or does neither.
     * @param \Closure(): void $work
     */
    public function consume(string $hash, \Closure $work): void;
    public function dropResets(string $accountId): void;
    public function expire(int $now): void;
}
