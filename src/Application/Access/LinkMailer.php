<?php
declare(strict_types=1);
namespace SubsMan\Application\Access;

use SubsMan\Application\Account\AccountRules;
use SubsMan\Application\Dto\{Account, Mail};
use SubsMan\Application\Port\{LinkRepository, MailSender};

/** Mails links to the person they are for. A link that could not be sent stops working. */
final readonly class LinkMailer
{
    /**
     * @param MailSender|null $mail null as long as the address is not configured
     * @param string $address of the installation from its configuration, a request could name a foreign one
     */
    public function __construct(private LinkService $service, private LinkRepository $links, private ?MailSender $mail, private string $address) {}

    /** Admins never see this link, otherwise they could take over the account. */
    public function reset(Account $account, int $now): void
    {
        $mail = $this->mail();
        $key = $this->service->reset($account, $now);
        $this->deliver($mail, $account->email, Mail::passwordReset($this->link(LinkPurpose::Reset, $key)), fn() => $this->links->dropResets($account->id));
    }

    /** The recipient is only used for this mail and not stored. */
    public function invite(InviteCommand $command, string $recipient, string $sender, int $now): void
    {
        $recipient = AccountRules::email($recipient);
        $mail = $this->mail();
        $key = $this->service->invite($command, $now);
        $this->deliver($mail, $recipient, Mail::invitation($command, $sender, $this->link(LinkPurpose::Invite, $key)), fn() => $this->service->withdraw($key));
    }

    private function mail(): MailSender { return $this->mail ?? throw new AccessRejected('mail.unavailable'); }

    private function link(LinkPurpose $purpose, #[\SensitiveParameter] string $key): string { return rtrim($this->address, '/') . '/#' . $purpose->value . '=' . $key; }

    /** @param \Closure(): void $undo */
    private function deliver(MailSender $sender, string $recipient, Mail $mail, \Closure $undo): void
    {
        try { $sender->send($recipient, $mail); }
        catch (\Throwable) {
            $undo();
            throw new AccessRejected('mail.failed');
        }
    }
}
