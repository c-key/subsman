<?php
declare(strict_types=1);
namespace SubsMan\Infrastructure\Mail;

use PHPMailer\PHPMailer\PHPMailer;
use SubsMan\Application\Dto\Mail;
use SubsMan\Application\Port\MailSender;

final readonly class SmtpMailSender implements MailSender
{
    /** @param array<string, mixed> $smtp */
    public function __construct(private array $smtp) {}

    #[\Override]
    public function send(string $recipient, Mail $mail): void
    {
        $smtp = $this->smtp;
        $mailer = new PHPMailer(true);
        $mailer->isSMTP();
        $mailer->Timeout = 15;
        $mailer->CharSet = 'UTF-8';
        $mailer->Host = $smtp['host'];
        $mailer->Port = $smtp['port'];
        $mailer->SMTPAuth = true;
        $mailer->Username = $smtp['username'];
        $mailer->Password = $smtp['password'];
        $mailer->SMTPSecure = match ($smtp['security']) {
            'tls' => PHPMailer::ENCRYPTION_STARTTLS,
            'ssl' => PHPMailer::ENCRYPTION_SMTPS,
            default => throw new \RuntimeException('SMTP-TLS fehlt.'),
        };
        $mailer->setFrom($smtp['from'], 'SubsMan');
        $mailer->addAddress($recipient);
        $mailer->Subject = $mail->subject;
        $mailer->Body = $mail->body;
        $mailer->send();
    }
}
