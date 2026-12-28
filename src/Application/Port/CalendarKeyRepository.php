<?php
declare(strict_types=1);
namespace SubsMan\Application\Port;

/** Stores only the hash of the secret in a calendar address. */
interface CalendarKeyRepository
{
    /** @param string|null $hash null ends the subscription */
    public function save(string $accountId, ?string $hash): void;
    public function has(string $accountId): bool;
    public function accountOf(string $hash): ?string;
}
