<?php
declare(strict_types=1);
namespace SubsMan\Application\Dto;

use SubsMan\Application\Access\InviteCommand;
use SubsMan\Application\Preference\ChannelKind;

final readonly class Mail
{
    public function __construct(public string $subject, public string $body) {}

    public static function reminder(Reminder $reminder, ?string $owner = null): self
    {
        $date = implode('.', array_reverse(explode('-', $reminder->date->value)));
        return new self('SubsMan: ' . $reminder->kind . ' am ' . $date, $reminder->name . "\n" . $reminder->kind . ' am ' . $date . "\n" . ($owner === null ? '' : "Vertrag von $owner\n"));
    }

    /** Tells the reader why the message did not arrive where expected. */
    public function insteadOf(ChannelKind $kind): self
    {
        $name = match ($kind) { ChannelKind::Ntfy => 'ntfy', ChannelKind::Webhook => 'den Webhook' };
        return new self($this->subject, $this->body . "\nDer Versand über $name ist fehlgeschlagen, deshalb kommt diese Erinnerung per E-Mail. Prüfe die Adresse unter „Meine Daten“.\n");
    }

    public static function channelTest(): self { return new self('SubsMan: Testnachricht', "Hier kommen ab jetzt deine Erinnerungen an.\n"); }

    public static function invitation(InviteCommand $invitation, string $sender, #[\SensitiveParameter] string $address): self
    {
        $days = $invitation->days === 1 ? 'einen Tag' : $invitation->days . ' Tage';
        return new self('SubsMan: Einladung', "Hallo $invitation->name,\n\n$sender lädt dich zu SubsMan ein. Über diesen Link legst du dein Konto an. Er gilt $days und nur einmal.\n\n$address\n\n"
            . "Kennst du $sender nicht, brauchst du nichts zu tun.\n");
    }

    public static function passwordReset(#[\SensitiveParameter] string $address): self
    {
        return new self('SubsMan: Neues Passwort setzen', "Über diesen Link setzt du ein neues Passwort. Er gilt einen Tag und nur einmal.\n\n$address\n\n"
            . "Hast du das nicht angefragt, brauchst du nichts zu tun. Dein bisheriges Passwort gilt weiter.\n");
    }
}
