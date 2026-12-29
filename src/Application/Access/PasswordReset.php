<?php
declare(strict_types=1);
namespace SubsMan\Application\Access;

use SubsMan\Application\Dto\{Account, Mail};
use SubsMan\Application\Port\{LinkRepository, MailSender};

/** Mails the link to the owner of the account. Admins never see it, otherwise they could take over the account. */
final readonly class PasswordReset
{
    /**
     * @param MailSender|null $mail null as long as the address is not configured
     * @param string $address of the installation from its configuration, a request could name a foreign one
     */
    public function __construct(private LinkService $service, private LinkRepository $links, private ?MailSender $mail, private string $address) {}

    public function send(Account $account, int $now): void
    {
        if (!$this->mail) { throw new AccessRejected('reset.unavailable'); }
        $key = $this->service->reset($account, $now);
        try { $this->mail->send($account->email, Mail::passwordReset(rtrim($this->address, '/') . '/#reset=' . $key)); }
        catch (\Throwable) {
            $this->links->dropResets($account->id);
            throw new AccessRejected('reset.failed');
        }
    }
}
