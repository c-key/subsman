<?php
declare(strict_types=1);
namespace SubsMan\Application\Access;

use SubsMan\Application\Account\AccountRules;
use SubsMan\Application\Dto\Account;
use SubsMan\Application\Port\{LinkRepository, ShareRepository, UserRepository};

/** Invitations and password links. The keys are only returned, never stored. */
final readonly class LinkService
{
    private const int DAY = 86400;

    public function __construct(private LinkRepository $links, private UserRepository $users, private ShareRepository $shares) {}

    public function invite(InviteCommand $command, int $now): string
    {
        return $this->create(static fn(string $hash): Link => new Link(
            $hash, LinkPurpose::Invite, $command->name, $command->role, $command->share, null, $command->adminId, $now + $command->days * self::DAY,
        ), $now);
    }

    public function withdraw(#[\SensitiveParameter] string $key): void { $this->links->withdraw(self::hash($key)); }

    /** An earlier link of the account stops working. */
    public function reset(Account $account, int $now): string
    {
        $this->links->dropResets($account->id);
        return $this->create(static fn(string $hash): Link => new Link(
            $hash, LinkPurpose::Reset, $account->name(), $account->role, false, $account->id, null, $now + self::DAY,
        ), $now);
    }

    /** @param \Closure(string): Link $link */
    private function create(\Closure $link, int $now): string
    {
        $key = bin2hex(random_bytes(32));
        $this->links->expire($now);
        $this->links->add($link(self::hash($key)));
        return $key;
    }

    public function open(#[\SensitiveParameter] string $key, int $now): Link
    {
        return $this->links->find(self::hash($key), $now) ?? throw new AccessRejected('link.invalid');
    }

    /** Returns the account that may be signed in now. A rejected address or username leaves the link valid. */
    public function redeem(RedeemCommand $command, int $now): string
    {
        $link = $this->open($command->key, $now);
        $hash = AccountRules::hash($command->password);
        if ($link->accountId !== null) {
            $id = $link->accountId;
            $this->links->consume($link->hash, fn() => $this->users->changeHash($id, $hash));
            return $id;
        }
        $account = new Account(bin2hex(random_bytes(16)), AccountRules::email($command->email), AccountRules::username($command->username), $link->role);
        $this->links->consume($link->hash, function () use ($link, $account, $hash, $now): void {
            $this->users->add($account, $hash);
            if ($link->createdBy === null) { return; }
            $this->users->setOrigin($account->id, $link->createdBy, $now);
            if ($link->share) { $this->shares->add($link->createdBy, $account->id); }
        });
        return $account->id;
    }

    private static function hash(#[\SensitiveParameter] string $key): string { return hash('sha256', $key); }
}
