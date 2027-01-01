# Entwicklung

## Einrichten

Nötig sind PHP 8.5.x oder 8.6.x mit `mbstring` und `pdo_sqlite`, Composer und Node.js ab 22.12.

```sh
composer install
npm --prefix frontend ci
cp config.example.php config.local.php
mkdir -m 700 "$PWD/data"
```

In `config.local.php` den absoluten Pfad zu `data` eintragen und `allow_http_local` auf `true` setzen. Danach:

```sh
npm --prefix frontend run build
php bin/console.php add-user person@example.org Erika
php -S 127.0.0.1:8080 -t public
```

Für Änderungen an der Oberfläche läuft zusätzlich `npx vite` in `frontend/`. Vite zeigt sie sofort und leitet `/api/` an PHP weiter. Farben und Icons lassen sich ohne PHP im [Design-Editor](frontend.md#designs) bearbeiten.

## Prüfen

| Befehl | Prüft | CI |
| --- | --- | --- |
| `composer test` | PHPUnit mit echtem SQLite | blockiert, PHP 8.5 und 8.6 |
| `composer quality:audit` | bekannte Lücken in der Lockdatei | blockiert |
| `composer quality:phpstan` | Typen, Level 8 | blockiert |
| `composer quality:complexity` | zyklomatische Komplexität bis 10 | blockiert |
| `composer quality:layers` | Schichten nach `deptrac.yaml` | blockiert |
| `composer quality:taint` | ungefilterte Eingaben mit Psalm | blockiert |
| `composer quality:mutation` | Aussagekraft der Tests für `Domain` und `Application` | blockiert unter 95 % erkannten Mutanten |
| `npm --prefix frontend audit` | bekannte Lücken in den npm-Paketen | blockiert |
| `npm --prefix frontend run verify` | Typen, Vitest, Build | blockiert |
| `npm --prefix frontend run e2e` | Abläufe im Browser, braucht vorher den Build | blockiert |
| [Sicherheitsscan](testing.md#sicherheitsscan-mit-owasp-zap) | Angriffe mit OWASP ZAP auf die API | nachts und bei Pull Requests nach `main`, scheitert bei hohem Risiko und Serverfehlern |

```mermaid
flowchart LR
    push[Push oder<br>Pull Request] --> acceptance[Workflow<br>Acceptance]
    push --> quality[Workflow<br>PHP quality]
    night[Nachts oder Pull Request<br>nach main] --> scan[Workflow<br>Security scan]
    scan --> zap[OWASP ZAP]
    zap --> r3[(zap)]
    acceptance --> php[PHPUnit<br>PHP 8.5 und 8.6]
    acceptance --> front[npm audit, Typen,<br>Vitest, Build]
    acceptance --> browser[Browsertests mit<br>PHP-Server und Apache]
    quality --> static[audit, phpstan, complexity,<br>layers, taint]
    quality --> mutation[mutation<br>mindestens 95 %]
    php --> r1[(php-coverage-…)]
    mutation --> r2[(mutation)]
```

Die Berichte hängen als Artefakte am Workflow-Lauf. Lokal liegen sie unter `build/`. `quality:mutation` und `composer test:coverage` brauchen Xdebug oder PCOV, Xdebug mit `XDEBUG_MODE=coverage`. Die Mindestquote steht als `minMsi` in `infection.json5`. Mutanten mit Zeitüberschreitung zählen als erkannt.

Für die Browsertests einmal `npx playwright install chromium` in `frontend/` ausführen oder mit `E2E_CHANNEL=msedge` einen installierten Browser nutzen. `PHP_BINARY` nennt PHP, wenn es nicht im Pfad liegt.

## Regeln

### Code

- Code, Kommentare und Commits sind englisch, Doku und Meldungen der Kommandozeile deutsch.
- Fachregeln gehören nach `Domain`, nicht in Controller, SQL oder Svelte. Die [Schichten](architecture.md#schichten) prüft Deptrac.
- PHP-Dateien beginnen mit `declare(strict_types=1);`. Klassen sind `final`, Commands und Wertobjekte `readonly`.
- Geld ist `Money`, ein Datum ist `Day`. Keine Gleitkommazahlen für Beträge, kein `date()` in Fachregeln. „Heute“ kommt als Parameter.
- Werte gelangen nur als Parameter in SQL.
- Kommentare erklären Gründe, die der Code nicht zeigt.

### Texte

- Jeder Text der Oberfläche steht auf Deutsch und Englisch in `i18n.ts`, jeder Fehlercode mit beiden Texten in `errors.ts`.
- Ein Begriff bleibt überall gleich, siehe [Begriffe](domain.md#begriffe).

### Daten

- Keine echten Verträge, Adressen oder Zugangsdaten in Code, Tests, Bildern oder Issues. Beispiele nutzen `example.org`.
- [Nichts Vertrauliches protokollieren](security.md#dateien-und-protokolle).

### Abhängigkeiten und CI

- `composer.lock` und `package-lock.json` sind versioniert. Die CI installiert mit `npm ci` und ohne Composer-Plugins und Skripte.
- GitHub Actions sind auf Commit-SHAs festgelegt und haben nur Leserechte. Die Container-Images unter `tools/` sind auf ihren Digest festgelegt. Dependabot schlägt monatlich Updates vor.
- Vor einer neuen Bibliothek prüfen, ob wenige eigene Zeilen reichen und ob die Lizenz zu MIT passt. Fremde Bestandteile im Release stehen in `THIRD-PARTY-NOTICES.md`.

### Git

- Ein Commit enthält eine Änderung mit ihren Tests und ihrer Doku. Die Betreffzeile ist ein englischer Imperativ, z. B. „Add monthly budgets“.
- Textdateien haben LF-Zeilenenden, siehe `.gitattributes`.
- `config.local.php`, `data/`, `build/` und der Build der Oberfläche bleiben außerhalb von Git.

## Anleitungen

### Neues Feld am Vertrag

```mermaid
flowchart LR
    sql[Migration<br>und Abfragen] --> domain[Domain<br>mit Grenzwert] --> mapper[Mapper in<br>Persistence] --> input[Ein- und Ausgabe<br>in Presentation] --> form[types.ts, drafts.ts,<br>Formular, Texte] --> docs[Tests<br>und Doku]
```

1. Migration unter `sql/migrations/user/` anlegen, `insert.sql` und `update.sql` unter `sql/contracts/` ergänzen.
2. Feld in `ContractDetails`, `Labels` oder `Terms` aufnehmen und dort prüfen.
3. Mapper in `src/Infrastructure/Persistence` und die Klassen für Ein- und Ausgabe in `src/Presentation/Http` erweitern.
4. In der Oberfläche `types.ts`, `drafts.ts`, `ContractForm.svelte` und `i18n.ts` anpassen. Klonen übernimmt das Feld über `drafts.ts`.
5. Tests für Grenzwerte, Speichern und Laden ergänzen, [Fachregeln](domain.md) und [Datenmodell](data-model.md) nachziehen.

### Neue Migration

1. Datei mit der nächsten Nummer anlegen, z. B. `sql/migrations/user/007-tags.sql`. Kein `BEGIN` und kein `PRAGMA user_version`, beides setzt der Migrator.
2. Das Update mit einer Datenbank im alten Stand testen, Beispiele stehen in `tests/SqliteMigrationTest.php`.
3. Tabelle in [Datenmodell](data-model.md#migrationen) ergänzen. Veröffentlichte Dateien nicht mehr ändern.

### Neue Route

1. Bei Schreibzugriffen auf Verträge einen Command und einen Handler unter `src/Application/Contract` anlegen, der die Revision prüft.
2. Controller-Methode schreiben, Eingaben über `Input` lesen, Route in `ApiRoutes` eintragen. Sollen Viewer sie nutzen, auch in `RouteAccess`.
3. Neue Fehler in `HttpError::fromException` und `errors.ts` aufnehmen.
4. Test über die HTTP-Schnittstelle schreiben und [API](api.md) ergänzen.
5. Eine gültige Anfrage in `tools/zap/record.mjs` eintragen, damit der Sicherheitsscan die Route angreift.

### Neues Design oder Icon

Siehe [Designs](frontend.md#designs) und [Icons](frontend.md#icons).

## Auswahl der Werkzeuge

Übernommen wurde, was ein vorhandenes Risiko prüft.

| Nicht übernommen | Grund |
| --- | --- |
| PHPMD | liest die PHP-8.4-Syntax `private(set)` nicht, PHP_CodeSniffer prüft stattdessen die Komplexität |
| Paket für Security-Header | drei feste Header brauchen keine Bibliothek |
| AntiXSS | die API liefert JSON, Svelte maskiert Ausgaben |
| Halite | V1 verschlüsselt keine Daten selbst, Kennwörter nutzen `password_hash` |
| Snuffleupagus | PHP-Erweiterung, auf Webhosting meist nicht installierbar |
| Bibliothek für Geld oder Datum | `Money`, `Day` und `Cycle` decken die Regeln ab und sind getestet |
