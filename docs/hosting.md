# SubsMan auf einem Shared-Hoster einrichten

Der Hoster braucht PHP 8.5.x oder 8.6.x mit `mbstring` und `pdo_sqlite` (SQLite ab 3.35) und HTTPS. Als Webserver ist Apache oder LiteSpeed mit `mod_rewrite` vorgesehen. Node.js, Composer und Git braucht er nicht.

## Bundle erstellen

Auf dem eigenen Rechner im Projektordner, einmal `composer install` und `npm --prefix frontend ci` vorausgesetzt:

```sh
composer bundle
```

Das Ergebnis liegt unter `build/release/subsman/` und als `build/release/subsman.zip`:

| Ordner oder Datei | Inhalt |
|---|---|
| `public/` | einziger Ordner, den das Web erreichen darf |
| `bin/`, `sql/`, `src/`, `vendor/` | Programm, Migrationen und Laufzeitpakete |
| `config.example.php` | Vorlage für die Konfiguration |
| `ANLEITUNG.md`, `LICENSE`, `THIRD-PARTY-NOTICES.md` | diese Anleitung und Lizenzen |

Tests, Entwicklungspakete, Quellen des Frontends, die eigene `config.local.php` und das eigene Datenverzeichnis sind nicht enthalten.

## Hochladen und einrichten

1. Den Inhalt in einen Ordner wie `subsman/` hochladen, der nicht öffentlich ist. `public/.htaccess` und `public/api/.htaccess` sind versteckte Dateien und müssen mit.
2. In der Hosting-Oberfläche die Domain auf `subsman/public` zeigen lassen, PHP 8.5 oder 8.6 wählen und HTTPS einschalten.
3. Neben `public/` einen leeren Ordner `data/` anlegen, in den PHP schreiben darf. Üblich ist das Recht 700.
4. `config.example.php` als `config.local.php` kopieren und als Datenverzeichnis `'data' => __DIR__ . '/data',` eintragen. `allow_http_local` bleibt `false`.
5. Bei `url` die Adresse eintragen, unter der die Anwendung im Browser zu erreichen ist. Sie steht in den Mails für Einladungen und neue Passwörter.
6. Für Erinnerungen und diese Mails `mail_transport` auf `smtp` stellen und die Zugangsdaten des Postfachs eintragen.

Lässt sich die Domain nicht auf einen Unterordner richten, kommt der Inhalt von `public/` in das vorgegebene Webverzeichnis und alles andere eine Ebene darüber. `api/index.php` sucht `vendor/` und `src/` immer im Ordner über dem Webverzeichnis. Liegt das Datenverzeichnis im Webverzeichnis, verweigert SubsMan den Start.

## Erstes Konto anlegen

Das erste Konto ist Admin. Weitere Personen lädt es in der Anwendung unter „Konten“ mit einem Link ein.

Mit SSH auf dem Server:

```sh
php bin/console.php add-user person@example.org Erika
```

Ohne SSH auf dem eigenen Rechner: das Zip in einen eigenen Ordner entpacken, dort `data/` und `config.local.php` wie oben anlegen und denselben Befehl ausführen. Danach `data/accounts.sqlite` in das `data/` auf dem Server hochladen. Das geht nur vor der ersten Benutzung, später würde die Datei die Konten auf dem Server überschreiben.

## Erinnerungen

In der Hosting-Oberfläche einen stündlichen Cronjob einrichten. Die Pfade nennt der Hoster:

```sh
/pfad/zu/php /pfad/zu/subsman/bin/console.php notify
```

Der Cronjob muss dieselbe PHP-Version nutzen wie die Website. Bietet der Hoster nur Aufrufe einer Webadresse an, verschickt SubsMan keine Erinnerungen, denn der Befehl läuft nur auf der Kommandozeile.

## Währungen umrechnen

Dieser Schritt ist freiwillig. Die Kurse liefert [Rates](https://github.com/c-key/rates), eine eigene kleine Anwendung mit eigener Domain.

1. Rates nach der Anleitung dort installieren und einmal `php bin/console.php update history` ausführen. Das lädt alle Kurse seit 1999.
2. In `config.local.php` von SubsMan die Adresse eintragen, z. B. `'rates_url' => 'https://rates.example.org/',`.
3. Einen täglichen Cronjob einrichten, etwa um 18 Uhr. Die EZB veröffentlicht gegen 16 Uhr, vorher muss der Cronjob von Rates gelaufen sein:

```sh
/pfad/zu/php /pfad/zu/subsman/bin/console.php rates
```

Der erste Lauf stellt eine Anfrage je Jahr seit 1999. Rates erlaubt 60 Anfragen je Minute.

## Prüfen

- Die Startseite zeigt die Anmeldung, und die Anmeldung gelingt.
- `https://<domain>/src/`, `https://<domain>/config.local.php` und `https://<domain>/data/` liefern nichts aus.
- `https://<domain>/api/design` zeigt einen Text wie `{"design":"standard"}`. Kommt stattdessen eine Fehlerseite 404, fehlt `public/api/.htaccess` oder `mod_rewrite`.
- Bleibt die Seite leer oder meldet einen Fehler, steht die Ursache im PHP-Fehlerprotokoll des Hosters.

## Aktualisieren

1. Cronjobs anhalten und `data/` und `config.local.php` herunterladen und aufbewahren.
2. Auf dem Server `bin/`, `sql/`, `src/`, `vendor/` und `public/` löschen und aus dem neuen Bundle hochladen. `data/` und `config.local.php` bleiben unberührt.
3. Einmal anmelden. Ausstehende Migrationen laufen beim Öffnen der Datenbank. Mit SSH geht es für alle Konten auf einmal: `php bin/console.php migrate`. Gab es vor diesem Update schon mehrere Konten und noch keine Rollen, danach einen Admin bestimmen: `php bin/console.php set-role person@example.org admin`.
4. Cronjobs wieder einschalten.

Migrationen gehen nur aufwärts. Zurück zum alten Stand führt nur das alte Bundle zusammen mit der Sicherung von `data/`.
