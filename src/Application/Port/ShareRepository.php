<?php
declare(strict_types=1);
namespace SubsMan\Application\Port;

use SubsMan\Application\Dto\Account;

/** Which accounts may see the contracts of another one. */
interface ShareRepository
{
    public function add(string $ownerId, string $viewerId): void;
    public function remove(string $ownerId, string $viewerId): void;
    /** @return list<Account> */
    public function viewers(string $ownerId): array;
    /** @return list<Account> without blocked accounts and viewers */
    public function owners(string $viewerId): array;
    /** Does nothing when the contracts are not shared. */
    public function setReminders(string $ownerId, string $viewerId, bool $wanted): void;
    /** @return list<Account> the owners whose dates the viewer wants to be reminded of */
    public function reminding(string $viewerId): array;
}
