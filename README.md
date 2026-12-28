# SubsMan

Selbst gehosteter Vertragsplaner für getrennte Konten: Zahlungen, Kündigungsfristen, Verlängerungen und der Verlauf von Anbietern, Tarifen und Preisen. **V1-Kandidat, Abnahme mit echtem SMTP-Postfach und Zielhosting steht aus.**

[V1-Umfang und Abnahme](docs/v1.md) · [Architektur und API](docs/architecture.md) · [Entwicklung und Werkzeuge](docs/development.md) · [Teststrategie](docs/testing.md)

## Lokal ausprobieren

Voraussetzungen: PHP 8.5.x oder 8.6.x mit mbstring und PDO_SQLite (SQLite ab 3.35), Composer, Node.js ab 22.12 zum Bauen des Frontends.

```sh
composer install
npm --prefix frontend ci
npm --prefix frontend run verify
cp config.example.php config.local.php
mkdir -m 700 "$PWD/data"
```

In `config.local.php` den absoluten Pfad zum Datenverzeichnis eintragen und für einen lokalen HTTP-Test `allow_http_local` auf `true` setzen. Dann:

```sh
php bin/console.php add-user person@example.org Erika
php -S 127.0.0.1:8080 -t public
```

Im Browser `http://127.0.0.1:8080` öffnen. Die Anmeldung geht mit Benutzername oder E-Mail-Adresse. Der Benutzername ist freiwillig und lässt sich später setzen oder ändern: im Browser unter „Meine Daten“ oder mit `php bin/console.php set-username person@example.org Erika`. Unter „Meine Daten“ ändert man auch E-Mail-Adresse und Passwort. Tippfehler bei Anbietern, Zahlungsarten, Kategorien und Profilen lassen sich im Menü unter „Einträge verwalten“ für alle Verträge auf einmal beheben. Dort legt man auch Einträge an und löscht sie. Dort bekommen Kategorien und Zahlungsarten auch ein Icon, Profile eine Farbe und ein Bild. Erinnerungen gehen an die Adresse des Kontos. Mit `'mail_transport' => 'file'` schreibt `php bin/console.php notify` sie als Dateien nach `<data>/mail-outbox`, ohne etwas zu verschicken.

Die Umgebungsvariable `SUBSMAN_CONFIG` kann auf eine andere Konfigurationsdatei zeigen. Die Browsertests nutzen das für ihre Wegwerf-Installation.

## Bedienung in Kürze

- **Konto:** Das Menü oben rechts zeigt, wer angemeldet ist, und enthält den SQLite-Export und die Abmeldung.
- **Design:** Unter „Meine Daten“ wählt man Farben und Icons für das eigene Konto. Den Standard für die Anmeldeseite und neue Konten legt `design` in `config.local.php` fest. Wie man ein eigenes Design anlegt, steht unter [Architektur](docs/architecture.md).
- **Verträge:** farbige Karten mit Suche, Sortierung, Filter und Summen. Ein Vertrag lässt sich pausieren, klonen und löschen.
- **Konditionen:** Jede Zeile zeigt, von wann bis wann welcher Anbieter, Tarif und Preis galt. Künftige Änderungen lassen sich planen und bis zum Tag vor ihrer Wirksamkeit zurückziehen.
- **Zahlungen:** Fällige Zahlungen bestätigt man einzeln oder lässt sie automatisch als bezahlt annehmen. Zu jeder Zahlung gehören Betrag und bezahlter Zeitraum.
- **Fristen:** Aus Verlängerungstermin, Verlängerungsdauer und Kündigungsfrist berechnet SubsMan den letzten Kündigungstag. Ein eingetragenes Datum hat für die nächste Verlängerung Vorrang. Maßgeblich ist der Vertrag, die Berechnung ist keine Rechtsberatung.
- **Auswertung:** Anteile je Währung nach Kategorie, Profil, Zahlungsart oder Anbieter, Zahlungen je Monat, Verlauf der laufenden Kosten und teuerste Verträge. Der Zeitraum ist wählbar: letzte oder nächste zwölf Monate, Monat, Quartal, Jahr oder ein eigener bis 60 Monate. Er gilt für Zahlungen und Kostenverlauf, Anteile und Budgets zeigen den heutigen Stand. Maus, Antippen oder Pfeiltasten blenden Beträge und Anteile zu einem Monat oder Ringabschnitt ein. Währungen werden nicht umgerechnet. Ein Jahr zählt 365 Tage, Monatswerte sind ein Zwölftel davon.
- **Budgets:** Unter „Auswertung“ legt man Monatsbeträge für alle Verträge oder einzelne Kategorien fest, je Währung getrennt. Verglichen werden die laufenden Kosten pro Monat, eine Jahreszahlung zählt mit einem Zwölftel.
- **Termine:** Die Ansicht wechselt zwischen Liste und Monatskalender. Die Liste nennt je Vertrag die nächste Zahlung, der Kalender alle Zahlungen des Monats.
- **Kalender:** Unter „Termine“ lässt sich eine iCal-Datei herunterladen oder eine Abo-Adresse erstellen. Wer die Adresse kennt, sieht Vertragsnamen und Termine, aber keine Beträge. Ein Kalenderdienst im Internet erhält diese Daten ebenfalls. Der Kalenderdienst muss die Installation erreichen können. Eine neue Adresse macht die alte ungültig, „Abo beenden“ schaltet sie ab. Ein neues Passwort ändert daran nichts.

## PHP-Webhosting

- Nur `public/` als öffentliches Webverzeichnis einrichten. Konfiguration, SQLite-Dateien, Quellcode und `vendor/` gehören nicht in den Webroot. Web-PHP und CLI müssen in das Datenverzeichnis schreiben können. HTTPS aktivieren, `allow_http_local` ausgeschaltet lassen.
- Frontend lokal bauen und `public/index.html` und `public/assets/` mit ausliefern. Der Hoster braucht kein Node.js. Vor einem Release `public/assets/` leeren, weil der Build ältere Dateien liegen lässt.
- Abhängigkeiten mit `composer install --no-dev` für die PHP-Version des Zielsystems bereitstellen.
- `public/.htaccess` setzt bei Apache mit `mod_headers` den Schutz gegen Einbettung in fremde Seiten. Bei nginx die drei Header in der Serverkonfiguration setzen.
- Für den Versand `mail_transport` auf `smtp` stellen und SMTP mit TLS in `config.local.php` eintragen. In der Hosting-Oberfläche einen stündlichen Aufruf einrichten: `/absoluter/pfad/zu/php /absoluter/pfad/zu/subsman/bin/console.php notify`. Der Befehl endet bei Fehlern mit Code 1.
- Kontendatenbank und alle Nutzerdateien separat sichern. Der Export in der Oberfläche enthält nur die Vertragsdaten des angemeldeten Kontos und ersetzt kein Backup der Installation.

## Datenbankmigrationen

Die Kontendatenbank und die SQLite-Dateien der Nutzer haben getrennte, fortlaufend nummerierte Migrationen unter `sql/migrations/accounts/` und `sql/migrations/user/`. `PRAGMA user_version` speichert den Stand je Datenbank. Ausstehende Schritte laufen je Datenbank in einer Transaktion. Bei einem Fehler bleibt diese Datenbank unverändert, bereits migrierte andere Datenbanken bleiben auf dem neuen Stand.

Die Migration läuft beim Öffnen einer Datenbank. Für ein geplantes Update alle SQLite-Dateien sichern, Webzugriffe und Cron pausieren, den neuen Stand inklusive `sql/` und `vendor/` bereitstellen und dann migrieren:

```sh
php bin/console.php migrate
```

Migration `accounts/003` ergänzt den Benutzernamen, vorhandene Konten bleiben ohne. Die Migrationen `user/003` und `user/004` legen Tabellen für das Aussehen von Profilen und für Icons an, `user/005` die Liste der Einträge und die Listenansicht, `user/006` die Budgets. `accounts/004` ergänzt den Schlüssel für das Kalenderabo. Migration `user/002` übernimmt vorhandene Verträge und deren Monatsturnus. Die Zahlungshistorie beginnt für sie am Tag der Migration, damit keine alten Zahlungen als überfällig erscheinen.

Migrationen gehen nur aufwärts. Für eine Rückkehr zum alten Programmstand die gesicherten Datenbanken wiederherstellen. Veröffentlichte Migrationen nicht ändern, sondern eine neue Datei anlegen.

## Erinnerungen

SubsMan erinnert an Zahlungen, Kündigungsfristen, Verlängerungen, Tarifänderungen und Entscheidungsfristen, sobald der eingestellte Vorlauf erreicht ist. Jeder Termin wird nach erfolgreichem Versand vermerkt und nicht erneut verschickt. Das gilt auch, wenn eine zurückgezogene Änderung mit gleichem Termin wieder angelegt wird. Bricht der Lauf zwischen SMTP-Annahme und Vermerk ab, kann eine Mail doppelt ankommen. Verstrichene Termine werden nicht nachgeholt. Die Mails sind deutsch, die Oberfläche gibt es auf Deutsch und Englisch.

## Lizenz

MIT, siehe [LICENSE](LICENSE). Lizenzen fremder Bestandteile, auch der Icons, stehen in [THIRD-PARTY-NOTICES.md](THIRD-PARTY-NOTICES.md).
