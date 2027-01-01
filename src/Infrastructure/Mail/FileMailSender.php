<?php
declare(strict_types=1);
namespace SubsMan\Infrastructure\Mail;

use SubsMan\Application\Dto\Mail;
use SubsMan\Application\Port\MailSender;

/** Development adapter: stores each mail as a file, nothing leaves the machine. */
final readonly class FileMailSender implements MailSender
{
    public function __construct(private string $directory) {}

    #[\Override]
    public function send(string $recipient, Mail $mail): void
    {
        if (!is_dir($this->directory) && !mkdir($this->directory, 0700, true)) {
            throw new \RuntimeException('Postausgang kann nicht angelegt werden.');
        }
        $file = sprintf('%s/%s-%s.txt', $this->directory, gmdate('Ymd-His'), bin2hex(random_bytes(4)));
        if (file_put_contents($file, "An: $recipient\nBetreff: $mail->subject\n\n$mail->body", LOCK_EX) === false) {
            throw new \RuntimeException('E-Mail kann nicht abgelegt werden.');
        }
    }
}
