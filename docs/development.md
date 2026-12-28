# Entwicklung und Abgleich mit Hazuri

Referenz: [Hazuri e2e9a15](https://github.com/c-key/hazuri/tree/e2e9a15), insbesondere `docs/development.md`, `docs/result.md`, `composer.json` und die Qualitätskonfiguration. Stand 28.12.2026. Abgleich mit verfügbaren Gesprächsausschnitten, kein vollständiges Chatprotokoll. Diskutierte Kandidaten sind nicht automatisch Projektstandard.

| Entscheidung | Stand in SubsMan |
| --- | --- |
| KISS, DDD, Ports & Adapter, PSR-4 | Fachkern und Adapter getrennt, `SubsMan` statt fremdem Namespace. [Details](architecture.md) |
| PHP 8.5.x / 8.6.x, mbstring, PDO SQLite | Composer-Ziel, ersetzt 8.4. Vor Update Web- und CLI-PHP prüfen. CI zunächst 8.5, 8.6 separat nachweisen. |
| PHP-DI 7, PSR-3 / Monolog 3 | HTTP-Einstieg nutzt Container und Fehlerlogger. PHP-Fehlerlog statt eigener Logrotation, Betrieb muss Zugriff und Aufbewahrung regeln. |
| League Route 6, Nyholm PSR-7 und Server | In Composer aufgenommen, noch nicht im Request-Pfad. Nächster Schritt: begrenztes Body-Lesen und Session-Schutz mit HTTP-Vertragstests absichern, dann PSR-Middleware und Routing einführen. |
| Result statt Exceptions bei erwarteten Ausgängen | Ziel für fachliche Konflikte, keine Fremdbibliothek. Migration noch offen. |
| Classic und London | [Projektweite Teststrategie](testing.md). Reale SQLite-Tests bleiben Integrationstests. |
| PHP-Qualität und Abdeckung | Composer-Skripte und zwei GitHub-Workflows eingerichtet. Laufstatus in Actions prüfen. |
| Projektspezifische Unterschiede | Kontositzungen statt Sammlungs-Tokens, PHPMailer statt URI-Import, Svelte statt Übernahme einer fremden Oberfläche. Keine Übernahme von Hazuri-Speicherdaten, Importprotokollen oder Zugangsdaten. |

## Prüfen

Nach `composer install` und `npm --prefix frontend install`:

- `composer validate`, `composer test`, `npm --prefix frontend run verify` (Typprüfung und Build, kein Browsertest).
- `XDEBUG_MODE=coverage composer test:coverage` mit Xdebug: `src/` inklusive nicht ausgeführter Klassen. HTML und Cobertura unter `build/coverage/`, CI-Artefakt `php-coverage`. Keine Mindestquote. Separate Prozesse und Browser nicht mitgemessen.
- `composer quality:audit` prüft die lokal aufgelöste Lockdatei online. Ohne versionierte Lockdatei kann die Auflösung je Installation abweichen. Vor Release Lockdatei prüfen und einchecken.
- `composer quality:phpstan` (Level 5), `composer quality:phpmd` (Komplexität 10, Methode 50, Klasse 300), `composer quality:taint` (Psalm). Analyse von `src`, `bin`, `public`. Befunde und Werkzeugfehler getrennt sichten. Die vier Analyse-Schritte sind zunächst informativ; Installation und Acceptance bleiben reguläre Fehlerquellen.
- Deptrac, Infection und PHP_CodeSniffer sind Entwicklungsabhängigkeiten, keine aktiven CI-Prüfungen. Infection-Plugin deaktiviert. Zuerst Schichtregeln festlegen, dann Mutationstests für Datumsgrenzen und Revisionsschutz erproben. HTTP-Smoke- und Chromium-Tests sind noch nachzuziehen.
