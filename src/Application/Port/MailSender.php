<?php
declare(strict_types=1);
namespace SubsMan\Application\Port;

use SubsMan\Application\Dto\Mail;

interface MailSender
{
    public function send(string $recipient, Mail $mail): void;
}
