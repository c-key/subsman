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
        $known = $this->users->credentials($command->id);
        if (!$known || !password_verify($command->currentPassword, $known->hash)) { throw new AccountRejected('password', 'currentPassword'); }
        $account = new Account($command->id, AccountRules::email($command->email), AccountRules::username($command->username));
        $this->users->update($account, $command->newPassword === '' ? null : AccountRules::hash($command->newPassword));
    }
}
