<?php
declare(strict_types=1);
namespace SubsMan\Infrastructure\Mail;

use PHPMailer\PHPMailer\PHPMailer;
use SubsMan\Application\Dto\Reminder;
use SubsMan\Application\Port\ReminderSender;

final readonly class SmtpReminderSender implements ReminderSender
{
    /** @param array<string, mixed> $smtp */
    public function __construct(private array $smtp) {}

    #[\Override]
    public function send(string $recipient, Reminder $reminder): void
    {
        $smtp = $this->smtp;
        $mail = new PHPMailer(true);
        $mail->isSMTP();
        $mail->Timeout = 15;
        $mail->CharSet = 'UTF-8';
        $mail->Host = $smtp['host'];
        $mail->Port = $smtp['port'];
        $mail->SMTPAuth = true;
        $mail->Username = $smtp['username'];
        $mail->Password = $smtp['password'];
        $mail->SMTPSecure = match ($smtp['security']) {
            'tls' => PHPMailer::ENCRYPTION_STARTTLS,
            'ssl' => PHPMailer::ENCRYPTION_SMTPS,
            default => throw new \RuntimeException('SMTP-TLS fehlt.'),
        };
        $mail->setFrom($smtp['from'], 'SubsMan');
        $mail->addAddress($recipient);
        $text = new ReminderText($reminder);
        $mail->Subject = $text->subject;
        $mail->Body = $text->body;
        $mail->send();
    }
}
