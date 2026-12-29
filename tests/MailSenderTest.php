<?php
declare(strict_types=1);

use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\TestCase;
use SubsMan\Application\Dto\{Mail, Reminder};
use SubsMan\Domain\ValueObject\Day;
use SubsMan\Infrastructure\Mail\{MailSenderFactory, SmtpMailSender};

#[Group('classic')]
final class MailSenderTest extends TestCase
{
    public function testMailIsStoredInsteadOfSent(): void
    {
        $dir = sys_get_temp_dir() . '/subsman-mail-' . bin2hex(random_bytes(8));
        mkdir($dir, 0700);
        try {
            $day = new Day('2026-12-24');
            MailSenderFactory::create(['mail_transport'=>'file'], $dir)->send('test@example.org', Mail::reminder(new Reminder('k', 'Müsli-Abo', 'Zahlung', $day, $day)));
            $files = glob($dir . '/mail-outbox/*.txt') ?: [];
            self::assertCount(1, $files);
            self::assertSame("An: test@example.org\nBetreff: SubsMan: Zahlung am 24.12.2026\n\nMüsli-Abo\nZahlung am 24.12.2026\n", file_get_contents($files[0]));
        } finally {
            array_map(unlink(...), glob($dir . '/mail-outbox/*.txt') ?: []);
            @rmdir($dir . '/mail-outbox');
            rmdir($dir);
        }
    }

    public function testSmtpRemainsTheDefaultAndUnknownTransportFails(): void
    {
        self::assertInstanceOf(SmtpMailSender::class, MailSenderFactory::create(['smtp'=>[]], ''));
        $this->expectException(RuntimeException::class);
        MailSenderFactory::create(['mail_transport'=>'pigeon'], '');
    }

    /** The port is closed: a connection attempt would fail with a different error. */
    public function testSmtpWithoutEncryptionIsRefusedBeforeConnecting(): void
    {
        $day = new Day('2026-12-24');
        $sender = new SmtpMailSender(['host' => '127.0.0.1', 'port' => 1, 'username' => 'test', 'password' => 'test', 'from' => 'test@example.org', 'security' => '']);
        $this->expectExceptionObject(new RuntimeException('SMTP-TLS fehlt.'));
        $sender->send('test@example.org', new Mail('A', 'B'));
    }
}
