<?php
declare(strict_types=1);
namespace SubsMan\Application\Dto;

final readonly class Mail
{
    public function __construct(public string $subject, public string $body) {}

    public static function reminder(Reminder $reminder, ?string $owner = null): self
    {
        $date = implode('.', array_reverse(explode('-', $reminder->date->value)));
        return new self('SubsMan: ' . $reminder->kind . ' am ' . $date, $reminder->name . "\n" . $reminder->kind . ' am ' . $date . "\n" . ($owner === null ? '' : "Vertrag von $owner\n"));
    }

    public static function passwordReset(#[\SensitiveParameter] string $address): self
    {
        return new self('SubsMan: Neues Passwort setzen', "Über diesen Link setzt du ein neues Passwort. Er gilt einen Tag und nur einmal.\n\n$address\n\n"
            . "Hast du das nicht angefragt, brauchst du nichts zu tun. Dein bisheriges Passwort gilt weiter.\n");
    }
}
