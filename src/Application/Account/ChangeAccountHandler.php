<?php
declare(strict_types=1);
namespace SubsMan\Application\Account;

use SubsMan\Application\Dto\Account;
use SubsMan\Application\Exception\AccountRejected;
use SubsMan\Application\Port\UserRepository;

final readonly class ChangeAccountHandler
{
    public function __construct(private UserRepository $users) {}

    public function handle(ChangeAccountCommand $command): void
    {
        $account = new Account($command->id, AccountRules::email($command->email), AccountRules::username($command->username));
        // The username alone opens no account, address and password do.
        if ($command->newPassword !== '' || $account->email !== $this->users->get($command->id)?->email) { $this->confirm($command); }
        $this->users->update($account, $command->newPassword === '' ? null : AccountRules::hash($command->newPassword));
    }

    private function confirm(ChangeAccountCommand $command): void
    {
        $known = $this->users->credentials($command->id);
        if (!$known || !password_verify($command->currentPassword, $known->hash)) { throw new AccountRejected('password', 'currentPassword'); }
    }
}
