# Betrieb

Die Einrichtung auf dem Webspace beschreibt die [Installation](hosting.md). Diese Seite ist zum Nachschlagen.

## Konfiguration

SubsMan liest `config.local.php` neben `public/`. Die Umgebungsvariable `SUBSMAN_CONFIG` kann auf eine andere Datei zeigen.

| Schlüssel | Standard | Bedeutung |
| --- | --- | --- |
| `data` | keiner, Pflicht | absoluter Pfad zum Datenverzeichnis, beschreibbar und außerhalb des Webverzeichnisses |
| `timezone` | `Europe/Berlin` | bestimmt, wann ein neuer Tag beginnt |
| `allow_http_local` | `false` | erlaubt HTTP, nur auf dem eigenen Rechner einschalten |
| `design` | `standard` | Design der Anmeldeseite und neuer Konten |
| `mail_transport` | `smtp` | `smtp` verschickt, `file` legt Dateien unter `<data>/mail-outbox` ab |
| `smtp` | keiner | `host`, `port`, `username`, `password`, `from` und `security`: `tls` für STARTTLS (meist Port 587), `ssl` für TLS ab Verbindungsbeginn (meist Port 465) |

In der Vorlage `config.example.php` steht `mail_transport` auf `file`, damit niemand versehentlich Mails verschickt.

## Befehle

| Befehl | Wirkung |
| --- | --- |
| `php bin/console.php add-user <E-Mail> [Benutzername]` | Konto anlegen, das Passwort kommt über die Eingabe |
| `php bin/console.php set-username <E-Mail> <Benutzername>` | Benutzername setzen oder ändern |
| `php bin/console.php migrate` | alle Datenbanken auf den aktuellen Stand bringen |
| `php bin/console.php notify` | fällige Erinnerungen verschicken |

`add-user`, `set-username` und `notify` enden bei Fehlern mit Code 1. Läuft `notify` schon, endet der zweite Aufruf ohne Fehler.

Einen Befehl zum Löschen von Konten oder zum Zurücksetzen vergessener Passwörter gibt es nicht.

## Sichern und wiederherstellen

Zur Sicherung gehören das ganze Datenverzeichnis und `config.local.php`. Der Export in der Oberfläche enthält nur die Vertragsdaten eines Kontos und ersetzt sie nicht.

1. Cronjob anhalten und niemanden arbeiten lassen. Eine Datei, in die gerade geschrieben wird, lässt sich nicht sicher kopieren.
2. Datenverzeichnis und `config.local.php` kopieren.
3. Cronjob wieder einschalten.

Zum Wiederherstellen beides zurückkopieren. Der Programmstand muss gleich alt oder neuer sein als die Sicherung. Eine Datenbank mit neuerem Stand lehnt SubsMan ab.

Die Sicherung enthält Vertragsdaten, Passwort-Hashes und das SMTP-Passwort. Entsprechend geschützt aufbewahren.

## Aktualisieren

```mermaid
flowchart LR
    stop[Cronjob<br>anhalten] --> backup[data/ und<br>config.local.php<br>sichern] --> replace[Programm-<br>ordner<br>ersetzen] --> migrate[migrate<br>oder anmelden] --> check[Anmeldung<br>prüfen] --> start[Cronjob<br>einschalten]
    check -->|Fehler| rollback[altes Bundle und<br>Sicherung zurück]
```

Die einzelnen Schritte stehen in der [Installation](hosting.md#aktualisieren), die Regeln für Datenbankänderungen im [Datenmodell](data-model.md#migrationen).

## Fehlersuche

| Beobachtung | Ursache und Abhilfe |
| --- | --- |
| „HTTPS erforderlich.“ | Seite über `https://` öffnen. Zeigt die Adresse schon HTTPS, setzt der Hoster hinter einem Proxy die Servervariable `HTTPS` nicht. Das muss der Hoster einstellen |
| „Interner Serverfehler.“ | Typ des Fehlers im PHP-Fehlerprotokoll nachsehen. Häufig: `config.local.php` fehlt, Datenverzeichnis fehlt, ist nicht beschreibbar oder liegt im Webverzeichnis |
| „Zu viele Anmeldeversuche.“ | zehn Minuten nach dem ersten Versuch geht es weiter |
| „Der Vertrag wurde inzwischen geändert.“ | in einem anderen Fenster oder durch eine Umbenennung geändert, Vertrag neu öffnen |
| Keine Mails, `notify` meldet einen Fehler | Zugangsdaten und `security` prüfen. Der nächste Lauf versucht es erneut |
| Keine Mails, `notify` meldet nichts | `mail_transport` steht auf `file`, der Vorlauf ist nicht erreicht oder die Erinnerung wurde schon verschickt |
| `Schemaversion wird … nicht unterstützt` | Programm ist älter als die Datenbank, das neuere Bundle hochladen |
| Kalender zeigt alte Termine | das Kalenderprogramm fragt meist nur einmal am Tag ab |
