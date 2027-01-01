# Betrieb

Die Einrichtung auf dem Webspace beschreibt die [Installation](hosting.md). Diese Seite ist zum Nachschlagen.

## Konfiguration

SubsMan liest `config.local.php` neben `public/`. Die Umgebungsvariable `SUBSMAN_CONFIG` kann auf eine andere Datei zeigen.

| Schlüssel | Standard | Bedeutung |
| --- | --- | --- |
| `data` | keiner, Pflicht | absoluter Pfad zum Datenverzeichnis, beschreibbar und außerhalb des Webverzeichnisses |
| `timezone` | `Europe/Berlin` | bestimmt, wann ein neuer Tag beginnt |
| `allow_http_local` | `false` | erlaubt HTTP, nur auf dem eigenen Rechner einschalten |
| `url` | keiner | Adresse der Anwendung im Browser, z. B. `https://example.org/subsman/`. Steht in den Mails für Einladungen und neue Passwörter, ohne sie gehen diese Mails nicht |
| `design` | `standard` | Design der Anmeldeseite und neuer Konten |
| `rates_url` | leer | Adresse des [Kursdienstes](hosting.md#währungen-umrechnen), nur `https://`. Für den eigenen Rechner geht auch `http://localhost` oder `http://127.0.0.1`. Leer: keine Umrechnung |
| `mail_transport` | `smtp` | `smtp` verschickt, `file` legt Dateien unter `<data>/mail-outbox` ab |
| `smtp` | keiner | `host`, `port`, `username`, `password`, `from` und `security`: `tls` für STARTTLS (meist Port 587), `ssl` für TLS ab Verbindungsbeginn (meist Port 465) |

In der Vorlage `config.example.php` steht `mail_transport` auf `file`, damit niemand versehentlich Mails verschickt.

## Befehle

| Befehl | Wirkung |
| --- | --- |
| `php bin/console.php add-user <E-Mail> [Benutzername]` | Konto anlegen, das Passwort kommt über die Eingabe. Das erste Konto wird Admin, jedes weitere Editor |
| `php bin/console.php set-username <E-Mail> <Benutzername>` | Benutzername setzen oder ändern |
| `php bin/console.php set-role <E-Mail> <viewer\|editor\|admin>` | Rolle setzen, hebt auch eine Sperre auf |
| `php bin/console.php remove-user <E-Mail>` | Konto mit allen Verträgen löschen, fragt die E-Mail zur Bestätigung noch einmal ab |
| `php bin/console.php reset-link <E-Mail>` | Link für ein neues Passwort ausgeben, gilt einen Tag |
| `php bin/console.php migrate` | alle Datenbanken auf den aktuellen Stand bringen |
| `php bin/console.php notify` | fällige Erinnerungen verschicken |
| `php bin/console.php rates [all]` | neue Kurse laden, beim ersten Mal alle seit 1999. Mit `all` alle noch einmal |

Bei Fehlern enden die Befehle mit Code 1. Läuft `notify` schon, endet der zweite Aufruf ohne Fehler.

## Konten verwalten

Admins finden im Menü „Konten“ alle Konten und offenen Einladungen, jeweils mit dem Admin, der eingeladen hat. Was die Rollen dürfen, steht unter [Sicherheit](security.md#rollen).

- **Einladen:** Name, Rolle und Gültigkeit wählen, Link kopieren und selbst verschicken. Mit einer E-Mail-Adresse verschickt SubsMan den Link, dafür müssen `url` und der Mailversand eingerichtet sein. Mit „Darf meine Verträge sehen“ ist die Freigabe gleich dabei.
- **Passwort vergessen:** „Passwort zurücksetzen“ schickt der Person einen Link. Dafür müssen `url` und der Mailversand eingerichtet sein. Hat der einzige Admin sein Passwort vergessen, hilft `reset-link`.
- **Zum Viewer machen:** Eigene Verträge bleiben gespeichert, sind aber nicht erreichbar. Erinnerungen, Kalenderabo und eigene Freigaben ruhen. Als Editor hat das Konto alles wieder.
- **Sperren:** Das Konto wird abgemeldet und alles ruht, bis es entsperrt wird.
- **Löschen:** Alle Verträge des Kontos gehen verloren, zurück geht es nur über eine [Sicherung](#sichern-und-wiederherstellen). Will die Person ihre Daten behalten, muss sie vorher selbst exportieren. Zur Bestätigung ist der Name des Kontos einzugeben.

Beim Update einer Installation von vor den Rollen wird ein einziges vorhandenes Konto Admin. Bei mehreren Konten bleiben alle Editor, bis `set-role` einen Admin bestimmt.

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
| „Zu viele Versuche.“ | zehn Minuten nach dem ersten Versuch geht es weiter |
| „Der Vertrag wurde inzwischen geändert.“ | in einem anderen Fenster oder durch eine Umbenennung geändert, Vertrag neu öffnen |
| Keine Mails, `notify` meldet einen Fehler | Zugangsdaten und `security` prüfen. Der nächste Lauf versucht es erneut |
| „In der Konfiguration fehlt die Adresse der Anwendung (url).“ | `url` in `config.local.php` eintragen |
| Menüpunkt „Konten“ fehlt | das Konto ist kein Admin, `set-role` ausführen |
| Keine Mails, `notify` meldet nichts | das Konto ist gesperrt, `mail_transport` steht auf `file`, kein Vorlauf ist erreicht oder die Erinnerung wurde schon verschickt. Viewer bekommen Mails nur, wenn sie sie unter „Meine Daten“ eingeschaltet haben |
| Testnachricht an ntfy oder Webhook kommt nicht an | die Adresse muss mit HTTPS und IPv4 aus dem Internet erreichbar sein und mit einem Status von 200 bis 299 antworten. Server im eigenen Heimnetz gehen nicht. Der Hoster muss ausgehende Verbindungen erlauben (`allow_url_fopen`) |
| „Meine Daten“ meldet keinen oder einen alten Lauf | der Cronjob fehlt oder bricht ab. `notify` von Hand ausführen und die Ausgabe lesen |
| `Schemaversion wird … nicht unterstützt` | Programm ist älter als die Datenbank, das neuere Bundle hochladen |
| „Summen in“ fehlt | es sind keine Kurse geladen, oder alle Verträge haben dieselbe Währung |
| Vergangene Zahlungen sind mit dem neuesten Kurs umgerechnet | der Kursdienst hatte beim ersten `rates` noch keine alten Kurse. Dort `update history` ausführen, danach hier `rates all` |
| „Kurse nicht geladen“ | die Meldung nennt den Grund. `rates_url` im Browser öffnen, dort muss JSON mit Kursen stehen. Der Hoster muss ausgehende Verbindungen erlauben (`allow_url_fopen`) |
| Kalender zeigt alte Termine | das Kalenderprogramm fragt meist nur einmal am Tag ab |
