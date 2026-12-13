<?php
declare(strict_types=1);
namespace Vertragsplaner\Infrastructure;

use PHPMailer\PHPMailer\PHPMailer;
use Vertragsplaner\Application\Dto\Reminder;
use Vertragsplaner\Application\Port\ReminderSender;

final readonly class SmtpReminderSender implements ReminderSender
{
    public function __construct(private array $smtp) {}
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
        $mail->setFrom($smtp['from'], 'Vertragsplaner');
        $mail->addAddress($recipient);
        $mail->Subject = 'Vertragsplaner: ' . $reminder->kind;
        $mail->Body = $reminder->name . ': ' . $reminder->kind . ' am ' . $reminder->date->value;
        $mail->send();
    }
}
