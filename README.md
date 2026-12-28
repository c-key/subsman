# SubsMan

Selbst gehosteter Vertragsplaner für getrennte Konten: Zahlungen, Kündigungsfristen, Verlängerungen sowie angekündigte Preis- und Tarifänderungen. **Entwicklungsstand, noch keine getestete V1.**

[V1-Plan und Abnahme](docs/v1.md) · [Architektur und Entscheidungen](docs/architecture.md) · [Entwicklung und Hazuri-Abgleich](docs/development.md) · [Teststrategie](docs/testing.md)

## Lokal ausprobieren

Voraussetzungen: PHP 8.5.x oder 8.6.x (mit mbstring, PDO_SQLite und für die Anmeldung SQLite ≥ 3.35), Composer, Node.js ≥ 22.12 zum Bauen des Frontends und optional ein SMTP-Konto für den Versandtest.

```sh
composer install
npm --prefix frontend install
npm --prefix frontend run verify
cp config.example.php config.local.php
mkdir -m 700 "$PWD/data"
```

In `config.local.php` den absoluten Pfad zum Datenverzeichnis und für einen lokalen HTTP-Test `allow_http_local` auf `true` setzen. Dann:

```sh
php bin/console.php add-user person@example.org
php -S 127.0.0.1:8080 -t public
```

Im Browser `http://127.0.0.1:8080` öffnen. Das Konto nutzt die eingegebene Adresse auch für Erinnerungen. Für Tests ein zweites Konto anlegen.

## PHP-Webhosting

- Nur `public/` als öffentliches Webverzeichnis konfigurieren. Konfiguration, SQLite-Dateien, Quellcode und `vendor/` gehören außerhalb des Webroots. Das Datenverzeichnis muss für Web-PHP und CLI beschreibbar sein. HTTPS aktivieren und `allow_http_local` ausgeschaltet lassen.
- Svelte lokal bauen und die erzeugten Dateien unter `public/` mit ausliefern; Node.js ist auf dem Webhosting nicht erforderlich. Composer-Abhängigkeiten für die PHP-Version des Zielsystems bereitstellen (im Betrieb ohne Entwicklungsabhängigkeiten).
- SMTP mit TLS in `config.local.php` hinterlegen. In der Hosting-Oberfläche einen wiederkehrenden Aufruf mit PHP-CLI einrichten: `/absoluter/pfad/zu/php /absoluter/pfad/zu/subsman/bin/console.php notify`. Für den Anfang eignet sich ein stündlicher Lauf; Cron-Ausgaben beziehungsweise Fehler überwachen.
- Konto-Datenbank und alle Nutzerdateien separat sichern. Der Export in der Oberfläche enthält den SQLite-Stand des angemeldeten Kontos, aber keine Konten oder Passwörter. Er ersetzt kein Backup der Installation.

## Datenbankmigrationen

Die zentrale Kontendatenbank und die SQLite-Dateien der einzelnen Nutzer haben getrennte, fortlaufend nummerierte SQL-Migrationen unter `sql/migrations/accounts/` und `sql/migrations/user/`. Jede Datei steht für eine Version; `PRAGMA user_version` speichert den Stand je Datenbank. Ausstehende Schritte laufen je Datenbank in einer gemeinsamen Transaktion. Bei einem Fehler bleiben deren Schema und Versionsnummer unverändert; bereits erfolgreich migrierte andere Datenbanken bleiben auf ihrem neuen Stand.

Die Migration läuft beim Öffnen einer Datenbank. Für ein geplantes Update zuerst alle SQLite-Dateien sichern, Webzugriffe und Cron pausieren, den neuen Programmstand inklusive `sql/` bereitstellen, den Composer-Autoloader mit `composer install` aktualisieren und anschließend explizit migrieren:

```sh
php bin/console.php migrate
```

Der Befehl bearbeitet die Kontendatenbank und die Vertragsdatenbanken aller registrierten Konten. Ein wiederholter Aufruf überspringt aktuelle Datenbanken. Neue Schemaänderungen bekommen eine neue SQL-Datei; veröffentlichte Migrationen nicht ändern. Die Migrationen sind nur aufwärts gerichtet; für eine Rückkehr zum alten Programmstand die gesicherten Datenbanken wiederherstellen.

## Architektur

Frameworkfreie PHP-JSON-API, responsive Svelte-Oberfläche und PDO-SQLite. Schreiboperationen laden einen Vertrag mit sämtlichen Konditionen über das Repository, prüfen Regeln im Aggregat und speichern in einer Transaktion. Für die Vertragsliste gibt es eine direkte SQL-Projektion. Das ist eine schlanke Trennung von Commands und Queries (CQRS), ohne getrennte Datenbanken je Lese- und Schreibmodell, Event Sourcing oder ORM. SQL und SMTP bleiben in der Infrastruktur. Spätere Messenger können den Versandport implementieren.

Kündigungs- und Verlängerungsdaten werden explizit erfasst; es werden keine rechtlich verbindlichen Fristen berechnet. Geplante Preis- und Tarifänderungen können bis zum Tag vor ihrer Wirksamkeit zurückgezogen werden. Die bisherigen Konditionen gelten dann unverändert weiter. Nachfolgende Cron-Läufe planen für die zurückgezogene Änderung keine Erinnerungen mehr ein. Bereits versendete E-Mails werden nicht zurückgerufen. Wird eine Änderung erneut mit identischem Termin erfasst, unterdrückt ein vorhandener Versandvermerk eine erneute Erinnerung für denselben Termin. Die nächste wiederkehrende Zahlung wird aus erstem Zahlungstermin und Monatsintervall abgeleitet. Bereits protokollierte Erinnerungen werden nicht erneut versendet. SMTP-Versand und SQLite-Protokoll sind nicht atomar: Bei einem Abbruch nach SMTP-Annahme, aber vor dem Speichern, kann die E-Mail erneut versendet werden. Für bereits verstrichene Termine wird nichts nachgeholt.

### Svelte-Frontend

`frontend/index.html` und `frontend/main.js` sind die Vite-Einstiegspunkte. `frontend/App.svelte` koordiniert Sitzung und Ansicht. Die übrigen Teile liegen unter `frontend/src/`:

- `features/auth/`: Anmeldung und deren Formularzustand.
- `features/contracts/`: Vertragsübersicht, Vertragsdetails, Formulare und Preisformatierung.
- `lib/api/`: gemeinsamer HTTP-Client für die eigenständige PHP-API.
- `styles/`: globale Basisstile; komponentenspezifische Stile können in den jeweiligen Svelte-Dateien bleiben.

Die Feature-Komponenten bekommen Daten und Aktionen von `App.svelte`. Der statische Build für das PHP-Webhosting bleibt unverändert. Nach dem Wechsel des PHP-Namespace auf `SubsMan\` den Composer-Autoloader mit `composer dump-autoload` neu erzeugen, falls die Abhängigkeiten bereits installiert sind.

## Lizenz und Frontend-Prüfung

SubsMan steht unter der MIT-Lizenz (siehe `LICENSE`). Die Svelte-Komponenten verwenden TypeScript. `npm --prefix frontend run verify` prüft die Typen mit `svelte-check` und startet bei Erfolg den Vite-Build. Pico CSS wird lokal eingebunden; ein CDN oder laufender Node-Server ist nicht erforderlich. Die Sprachwahl (Deutsch/Englisch) gilt für die Oberfläche und wird, wenn möglich, im Browser gespeichert. API-Fehler werden über `error.code` auf Deutsch oder Englisch angezeigt. E-Mails sind noch deutsch. Bei der Aktualisierung Frontend und API zusammen ausliefern: Fehler enthalten jetzt ein Objekt statt eines Texts, z. B. `{"error":{"code":"contract.stale"}}` (HTTP 409). Schreibende Anfragen benötigen `Content-Type: application/json`, `X-Vertragsplaner: 1` und ein JSON-Objekt (maximal 32 KiB).

## Tests

Die [projektweite Teststrategie](docs/testing.md) kombiniert Classic (Detroit) für Zustand und Ergebnisse mit London (Mockist) für Interaktionen an den Ports.

Automatisiert: `composer test`. Zusätzlich als Browser-Abnahme prüfen:

1. Zwei Konten anlegen und prüfen, dass das zweite weder in der Liste noch per API-ID auf den Vertrag des ersten zugreifen kann.
2. Vertrag mit Monatsturnus ab dem 31. und eine spätere Preisänderung anlegen. Preise vor und ab Wirksamkeit, Konditionshistorie und die getrennten Termine kontrollieren.
3. Den SQLite-Export prüfen: Er enthält die Vertragsdaten dieses Kontos, nicht die zentrale Kontenliste.
4. Einen bevorstehenden Termin mit bereits begonnenem Erinnerungsfenster anlegen. Den Versandjob zweimal ausführen und genau eine E-Mail für denselben Termin erwarten.
5. Formulare und Übersicht auf einem schmalen Bildschirm prüfen.

Nicht Teil der ersten Version: Prepaid/Guthaben, gemeinsame Verträge, Messenger, Offline-Bearbeitung und Synchronisation.
