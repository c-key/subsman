<?php
declare(strict_types=1);
namespace SubsMan\Infrastructure\Mail;

use SubsMan\Application\Port\MailSender;

final class MailSenderFactory
{
    /** @param array<string, mixed> $config */
    public static function create(array $config, string $dataDirectory): MailSender
    {
        return match ($config['mail_transport'] ?? 'smtp') {
            'smtp' => new SmtpMailSender($config['smtp'] ?? throw new \RuntimeException('SMTP-Konfiguration fehlt.')),
            'file' => new FileMailSender($dataDirectory . '/mail-outbox'),
            default => throw new \RuntimeException('Unbekannter Mailversand.'),
        };
    }
}
