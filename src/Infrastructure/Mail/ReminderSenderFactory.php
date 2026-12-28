<?php
declare(strict_types=1);
namespace SubsMan\Infrastructure\Mail;

use SubsMan\Application\Port\ReminderSender;

final class ReminderSenderFactory
{
    /** @param array<string, mixed> $config */
    public static function create(array $config, string $dataDirectory): ReminderSender
    {
        return match ($config['mail_transport'] ?? 'smtp') {
            'smtp' => new SmtpReminderSender($config['smtp'] ?? throw new \RuntimeException('SMTP-Konfiguration fehlt.')),
            'file' => new FileReminderSender($dataDirectory . '/mail-outbox'),
            default => throw new \RuntimeException('Unbekannter Mailversand.'),
        };
    }
}
