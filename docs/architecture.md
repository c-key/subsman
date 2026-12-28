# Architektur und Entscheidungen

Stand 28.12.2026 · [V1](v1.md) · [Werkzeuge](development.md)

## A1: Kleiner modularer Monolith

Fachliche Modellierung (DDD) und Ports & Adapter ohne Vollframework. PHP und der statische Svelte-Build bilden ein Release, der Hoster braucht keinen Node-Dienst.

```text
Browser → public/api.php → Kernel → ApiRoutes → Controller → Handler → Domain
Cron    → bin/console.php → SendReminders → ReminderSchedule / ReminderSender
Infrastructure → implementiert die Application-Ports mit PDO/SQLite, PHPMailer oder Dateien
```

`Domain` kennt weder HTTP noch SQL, Container oder Logger. `Application` definiert die Ports und einen Handler je Schreibfall. `Infrastructure/Bootstrap` verdrahtet den HTTP-Einstieg über PHP-DI, `Installation` öffnet die Adapter des Kontos. `composer quality:layers` prüft diese Abhängigkeiten.

Keine Vertragsdaten, Request-Bodies, Kennwörter oder SMTP-Konfiguration loggen. Bei Fehlern protokolliert der Einstiegspunkt nur den Typ.

## A2: Verträge und Konsistenz

`Contract` ist das Aggregat. Es enthält die Konditionen und leitet daraus Zeiträume, Zahlungstermine und Fristen ab. Der Anbieter gehört zu den Konditionen, damit ein Wechsel im Verlauf sichtbar bleibt.

- Das Ende eines Zeitraums wird nicht gespeichert. Es ist der Tag vor den nächsten Konditionen oder das Vertragsende.
- Termine zählen immer ab dem ersten Termin, nicht ab dem letzten. So kommt der 31. nach einem kurzen Monat zurück.
- Das Verlängerungsdatum ist der erste Tag der neuen Laufzeit. Der letzte Kündigungstag liegt einen Tag vor dem Datum, das sich nach Abzug der Kündigungsfrist ergibt.
- Beim Pausieren entfallen Zahlungen ab diesem Tag. Beim Fortsetzen werden die ausgefallenen Zahlungen als übersprungen eingetragen.
- Beginn und bereits wirksame Konditionen lassen sich berichtigen, aber nicht zurückziehen.

Schreibzugriffe auf vorhandene Verträge brauchen die gelesene ganzzahlige Revision. Bei einem Konflikt neu laden, nicht blind wiederholen. Revision und Historie werden in einer Transaktion gespeichert.

`ContractViews` liefert Liste, Agenda und Details aus dem Aggregat. Eine eigene SQL-Projektion gäbe es nur mit einer zweiten Kalenderlogik. Eine Datenbank je Konto, kein ORM, kein Event Sourcing. Das Konto kommt aus der Sitzung, nie aus einem Vertragsfeld. Einzige Ausnahme ist das Kalenderabo, dort bestimmt der Schlüssel das Konto. Die Sitzung hängt am Passwort-Hash: Nach einem Passwortwechsel sind andere Geräte abgemeldet. Anmeldungen und Änderungen am Konto teilen sich ein Limit von zwölf Versuchen in zehn Minuten je IP-Adresse.

## A3: HTTP-Schnittstelle

PSR-7-Nachrichten (Nyholm), ein PSR-15-Handler als `Kernel` und league/route für die Pfade. Aufruf über `api.php?route=<Pfad>`, damit das Hosting keine URL-Umschreibung braucht.

| Methode und Pfad | Zweck |
| --- | --- |
| `POST login`, `POST logout` | Sitzung, 12 Stunden Leerlauf. `login` ist Benutzername oder E-Mail |
| `GET account`, `PUT account` | Benutzername, E-Mail und Design des angemeldeten Kontos. Bei `PUT` ist `newPassword` leer oder das neue Passwort. `currentPassword` prüft der Server nur bei neuer E-Mail oder neuem Passwort |
| `GET contracts`, `POST contracts` | Liste mit Agenda, allen Einträgen samt Anzahl der Verträge (`labels`), ihrem Aussehen (`profiles`, `icons`) und der Listenansicht (`layout`) und der Terminansicht (`agendaLayout`), Anlage mit ersten Konditionen |
| `GET`, `PUT`, `DELETE contracts/{id}` | Details, Stammdaten ändern, löschen |
| `POST contracts/{id}/suspend`, `…/resume` | pausieren, fortsetzen |
| `POST`, `PUT`, `DELETE contracts/{id}/terms` | Konditionen planen, berichtigen, zurückziehen |
| `PUT`, `DELETE contracts/{id}/payments` | Zahlung eintragen, wieder öffnen |
| `POST`, `DELETE labels` | Eintrag anlegen oder löschen: `kind` (`provider`, `paymentMethod`, `category`, `profile`), `name`. Löschen leert das Feld in allen Verträgen und Zeiträumen |
| `PUT labels` | Eintrag umbenennen: `kind`, `from`, `to`. Ein vorhandener Zielname führt beide zusammen |
| `PUT icons` | Icon einer Kategorie oder Zahlungsart: `kind`, `name`, `icon`, leer zum Entfernen |
| `PUT profiles` | Farbe und Bild eines Profils |
| `PUT preferences` | Eine Einstellung des Kontos je Anfrage: `layout` ist `cards` oder `table`, `agendaLayout` ist `list` oder `calendar`, `design` der Name eines Designs |
| `GET design` | Design der Anmeldeseite, ohne Sitzung |
| `GET statistics/{from}/{to}` | Ganze Monate wie `2026-12`, beide eingeschlossen, höchstens 60, sonst `statistics.period`. `payments` je Vertrag und Monat, `trend` mit den Jahreskosten zum Monatsende. Erfasste Beträge ersetzen den Preis, übersprungene Zahlungen zählen nicht |
| `GET agenda/{month}` | Alle Termine eines Monats wie `2026-12`, sonst `agenda.month`. Zahlungen mit Betrag und `state` (`paid`, `skipped`, `open`). `state` ist `null` bei geplanten Zahlungen, bei Zahlungen vor Beginn der Erfassung und bei Fristen |
| `PUT`, `DELETE budgets` | Monatsbudget: `currency`, `minor`, `category` leer für alle Verträge. Die Liste steht als `budgets` in `GET contracts` |
| `GET calendar` | iCal-Datei des Kontos, `&lang=en` für englische Texte |
| `POST`, `DELETE calendar` | Abo-Schlüssel erzeugen (Antwort `key`, ersetzt den bisherigen), Abo beenden |
| `GET calendar/{key}` | iCal-Datei ohne Sitzung |
| `GET export` | SQLite-Datei des Kontos |

Schreibende Anfragen brauchen `Content-Type: application/json`, `X-Vertragsplaner: 1` und ein JSON-Objekt mit höchstens 32 KiB. Beträge stehen als ganze Zahl in der kleinsten Einheit (`minor`), Intervalle als `{"count": 3, "unit": "month"}` mit `day`, `week`, `month` oder `year`. Gegenüber dem früheren Entwicklungsstand ersetzt `paymentEvery` das Feld `paymentMonths`.

Fehler haben die Form `{"error":{"code":"contract.stale"}}`. Bei ungültigen Eingaben nennt `field` das Feld, wenn es bekannt ist. Die Oberfläche übersetzt den Code. Frontend und API zusammen ausliefern.

Anbieter, Zahlungsart, Kategorie und Profil sind Texte am Vertrag. Die Tabelle `labels` führt zusätzlich die Liste aller Einträge, damit es auch welche ohne Vertrag gibt. Beim Speichern eines Vertrags kommen neue Namen dazu. Umbenennen und Löschen sind SQL-Updates in einer Transaktion. Sie erhöhen die Revision jedes betroffenen Vertrags, damit ein noch offenes Formular den alten Namen nicht zurückschreibt. Profilbilder verkleinert der Browser auf 96 × 96 Pixel. Der Server nimmt nur PNG, JPEG und WebP bis 24.000 Zeichen als Data-URL an und prüft den Inhalt. SVG ist ausgeschlossen, weil es Skripte enthalten kann.

Die Icons sind Fluent Emoji von Microsoft (MIT) und liegen als einzelne Dateien im Repo. Gespeichert ist nur der Dateiname. Neue Icons brauchen eine Datei unter `frontend/src/assets/fluent-emoji` und einen Namen in einer Gruppe in `frontend/src/lib/iconGroups.ts`, ein Test vergleicht beides. Die Auswahl lädt Namen und Bilder erst bei Bedarf, Bilder nur im sichtbaren Ausschnitt. Die Suche in der Auswahl findet Namen und Gruppen. Logos von Zahlungsdiensten fehlen, weil sie Marken sind.

Ein Design ist ein Ordner unter `frontend/src/designs`. Der [Design-Editor](development.md#design-editor) legt ihn an, von Hand geht es auch. Nach dem nächsten Build steht es unter „Meine Daten“ zur Wahl:

- `design.json`: Bezeichnung auf Deutsch und Englisch und zwei Farben für die Vorschau.
- `design.css`: Variablen aus `standard/design.css` unter `:root:root[data-design=ordnername]`, je Farbe ein Wert für Hell und einer für Dunkel. Was fehlt, kommt aus dem Standard.
- `icons/`: wahlweise SVG-Dateien mit denselben Namen wie unter `assets/fluent-emoji`. Fehlende kommen von dort. Die mitgelieferten Designs tauschen keine Dateien aus, „Schlicht“ zeigt die Icons mit `--icon-filter` in Grau.

Ein Test prüft Variablennamen und Kontraste jedes Ordners. Die Wahl steht in `preferences` in der Datenbank des Kontos. Ohne eigene Wahl und auf der Anmeldeseite gilt `design` aus `config.local.php`. Der Server prüft nur die Schreibweise des Namens, einen unbekannten zeigt der Browser als Standard. Eine Kopie im `localStorage` verhindert, dass die Farben beim Laden wechseln.

Kalenderprogramme können sich nicht anmelden, deshalb steht der Abo-Schlüssel in der Adresse. Er gibt nur Lesezugriff auf Namen und Termine. Die Datenbank speichert nur seinen SHA-256-Hash, darum zeigt die Oberfläche die Adresse einmal an. Das Zugriffsprotokoll des Webservers enthält sie vollständig. Ein Passwortwechsel beendet das Abo nicht, weil sonst jeder Kalender neu einzurichten wäre.

Die Diagramme sind eigenes SVG und CSS ohne Bibliothek. Der Server liefert die Beträge, `features/statistics/costs.ts` gruppiert sie, `period.ts` berechnet die Zeiträume. `MonthBands.svelte` zeigt die Einzelheiten eines Monats für Maus, Finger und Tastatur.

Erwartete Fachfehler sind Exceptions, die `HttpError` in Statuscodes übersetzt. Ein eigener `Result`-Typ nach Hazuri ist zurückgestellt: Alle Aufrufer brechen bei einem Konflikt ab, ein zweiter Rückgabeweg brächte hier nur mehr Code.

## A4: Versand und Betrieb

`notify` läuft nur per CLI und sperrt parallele Läufe mit einer Datei. `mail_transport` wählt den Adapter: `smtp` verschickt, `file` legt Dateien unter `<data>/mail-outbox` ab. Fehlt der Eintrag, gilt `smtp`.

Der Schlüssel `Vertrag:Art:Datum:Zusatz` wird erst nach erfolgreichem Versand markiert. Sein Format und die deutschen Bezeichnungen der Art nicht ändern, sonst gehen Erinnerungen doppelt raus. SMTP-Annahme und Datenbankeintrag sind nicht atomar, daher gibt es keine Garantie für genau eine Zustellung.

## A5: Oberfläche

Svelte 5 mit TypeScript, Vite und lokalem Pico CSS, kein CDN. `App.svelte` koordiniert Sitzung und Ansicht. Unter `frontend/src/features/` liegen `account`, `auth`, `labels`, `contracts`, `agenda` und `statistics`, unter `frontend/src/lib/` API-Client, Texte, Beträge und gemeinsame Komponenten. Sprache und Thema speichert der Browser. Anlegen, Bearbeiten und Klonen öffnen dasselbe Formular als modalen Dialog. Die Farben stehen als Variablen am Anfang von `styles/app.css`: Orange für Aktionen im dunklen Thema, Blau im hellen, Grün für bezahlte Zahlungen, Rot zum Löschen.

Der Build schreibt eine Content Security Policy ohne Inline-Skripte in die Seite. `frame-ancestors` wirkt nur als Header, deshalb steht es in `public/.htaccess`.
