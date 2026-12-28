# Entwicklung und Werkzeuge

Grundlage der Konventionen: [Hazuri e2e9a15](https://github.com/c-key/hazuri/tree/e2e9a15). Stand 28.12.2026. Speicherdaten, Importprotokolle und Zugangsdaten aus Hazuri werden nicht übernommen.

## Prüfen

Nach `composer install` und `npm --prefix frontend ci`:

| Befehl | Prüft | CI |
| --- | --- | --- |
| `composer test` | PHPUnit mit echtem SQLite | blockiert, PHP 8.5 und 8.6 |
| `composer quality:audit` | bekannte Lücken in der Lockdatei | blockiert |
| `composer quality:phpstan` | Typen, Level 8 | blockiert |
| `composer quality:complexity` | zyklomatische Komplexität bis 10 | blockiert |
| `composer quality:layers` | Schichten nach `deptrac.yaml` | blockiert |
| `composer quality:taint` | ungefilterte Eingaben mit Psalm | blockiert |
| `composer quality:mutation` | Aussagekraft der Tests für `Domain` und `Application` | informativ |
| `npm --prefix frontend run verify` | Typen, Vitest, Build | blockiert |
| `npm --prefix frontend run e2e` | Abläufe im Browser, braucht vorher den Build | blockiert |

`quality:mutation` und `composer test:coverage` brauchen Xdebug oder PCOV, Xdebug mit `XDEBUG_MODE=coverage`. Berichte liegen unter `build/`. Eine Mindestquote gibt es noch nicht.

Für die Browsertests einmal `npx playwright install chromium` in `frontend/` ausführen oder mit `E2E_CHANNEL=msedge` einen installierten Browser nutzen. `PHP_BINARY` nennt PHP, wenn es nicht im Pfad liegt.

Zum Entwickeln der Oberfläche `php -S 127.0.0.1:8080 -t public` starten und in `frontend/` `npx vite`. Vite leitet `/api.php` weiter.

## Design-Editor

```sh
npm --prefix frontend run designer
```

Der Browser öffnet links den Editor für Farben, Rundung und Icons, rechts die echte Oberfläche mit erfundenen Verträgen. PHP und eine Anmeldung sind nicht nötig. Die Vorschau zeigt Hell und Dunkel, volle Breite und Handybreite, App und Anmeldeseite. Man kann sie bedienen, gespeichert wird dort nichts.

- Der Editor warnt, wenn ein Text zu wenig Kontrast hat. Derselbe Maßstab gilt im Test der Designs.
- Icons ersetzt man einzeln oder mehrere auf einmal über den Dateinamen. Der Editor nimmt SVG bis 200 KB und lehnt Skripte und externe Verweise ab.
- „Speichern“ schreibt nach `frontend/src/designs/<name>`. „Standard“ lässt sich öffnen, aber nur unter neuem Namen speichern. Angefangenes bleibt im Browser erhalten.
- Nach `npm --prefix frontend run build` oder `composer bundle` steht das Design unter „Meine Daten“ zur Wahl.

Editor und Speicherfunktion gibt es nur im Entwicklungsserver. Der Build enthält sie nicht.

## Regeln für Abhängigkeiten und CI

- `composer.lock` und `package-lock.json` sind versioniert. Die CI installiert mit `npm ci` und ohne Composer-Plugins und Skripte.
- GitHub Actions sind auf Commit-SHAs festgelegt und haben nur Leserechte. Dependabot schlägt monatlich Updates vor.
- Textdateien haben LF-Zeilenenden, siehe `.gitattributes`.

## Auswahl der Werkzeuge

Durchgesehen wurden mehrere Awesome-PHP-Listen. Übernommen wurde, was ein vorhandenes Risiko prüft.

| Nicht übernommen | Grund |
| --- | --- |
| PHPMD | liest die PHP-8.4-Syntax `private(set)` nicht, PHP_CodeSniffer prüft stattdessen die Komplexität |
| Paket für Security-Header | drei feste Header brauchen keine Bibliothek |
| AntiXSS | die API liefert JSON, Svelte maskiert Ausgaben |
| Halite | V1 verschlüsselt keine Daten selbst, Kennwörter nutzen `password_hash` |
| Snuffleupagus | PHP-Erweiterung, auf Webhosting meist nicht installierbar |
| Bibliothek für Geld oder Datum | `Money`, `Day` und `Cycle` decken die Regeln ab und sind getestet |
