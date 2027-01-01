# Oberfläche

Svelte 5 mit TypeScript, gebaut mit Vite, Grundgestaltung mit Pico CSS. Alles liegt im Build, die Seite lädt nichts von fremden Servern.

| Übersicht | Vertrag |
| --- | --- |
| ![Farbige Kacheln mit Preis, Anbieter und nächster Zahlung](images/contracts.png) | ![Farbleiste mit drei Preisen, Tabelle der Konditionen und Zahlungen](images/contract.png) |

## Aufbau

```mermaid
flowchart TD
    app["App.svelte<br>Sitzung, Ansicht, Daten, Fehler"]
    app --> auth[auth<br>Anmeldung]
    app --> contracts[contracts<br>Übersicht, Vertrag, Formulare]
    app --> agenda[agenda<br>Liste, Monatskalender, Abo]
    app --> statistics[statistics<br>Budgets und Diagramme]
    app --> labels[labels<br>Einträge verwalten]
    app --> account[account<br>Meine Daten, Design]
    app --> access[access<br>Konten, Freigaben, Links einlösen]
    app --> client["lib/api/client.js"]
    client --> php[(api/index.php)]
```

- `App.svelte` lädt und speichert. Die Ordner unter `src/features/` bekommen Daten und melden Aktionen zurück. Nur `ShareManager` und `UserManager` laden selbst, weil keine andere Ansicht ihre Daten braucht. Sie tun das über `run` der App, damit Fehler und Sperre der Knöpfe gleich bleiben.
- `src/lib/access.ts` hält fest, wessen Verträge zu sehen sind. Der API-Client hängt daraus `owner` an, und Komponenten blenden über `$editable` alle Änderungen aus.
- Rechnen, Filtern und Umwandeln steht in TypeScript-Dateien neben den Komponenten. Dort prüft Vitest es ohne Browser.
- `src/lib/` enthält API-Client, Texte, Beträge, Themen, Icons und gemeinsame Komponenten.
- Nach jeder Änderung lädt die App die Übersicht neu. Die Termine rechnet der Server.

| Gespeichert in | Was |
| --- | --- |
| Datenbank des Kontos | Kacheln oder Tabelle, Liste oder Kalender, Design, Währung der Summen |
| `localStorage` | Sprache, Hell oder Dunkel, Kopie des Designs gegen Farbwechsel beim Laden |
| nur im Speicher | wessen Verträge zu sehen sind, Suche, Filter, Sortierung, gewählter Zeitraum |

## Texte

Alle Texte stehen auf Deutsch und Englisch in `src/lib/i18n.ts`, Fehlertexte in `src/lib/api/errors.ts`. Die Mails sind deutsch.

## Designs

Ein Design ändert Farben, Rundung und Icons. Es ist unabhängig von Hell und Dunkel. Mitgeliefert sind Standard, Wald, Beere und Schlicht.

```mermaid
flowchart LR
    own{Eigene Wahl<br>im Konto?} -->|ja| known
    own -->|nein, oder<br>Anmeldeseite| config[design aus<br>config.local.php] --> known
    known{Im Build<br>vorhanden?} -->|ja| use[dieses Design]
    known -->|nein| standard[Standard]
```

Jedes Design ist ein Ordner unter `frontend/src/designs`:

| Datei | Inhalt |
| --- | --- |
| `design.json` | Bezeichnung auf Deutsch und Englisch, zwei Farben für die Vorschau |
| `design.css` | Variablen unter `:root:root[data-design=ordnername]`, je Farbe ein Wert für Hell und Dunkel. Was fehlt, kommt aus `standard/design.css` |
| `icons/` | wahlweise SVG-Dateien mit denselben Namen wie unter `src/assets/fluent-emoji` |

Am einfachsten geht es mit dem Editor:

```sh
npm --prefix frontend run designer
```

Links stehen Farben, Rundung und Icons, rechts die echte Oberfläche mit erfundenen Verträgen. PHP und eine Anmeldung sind nicht nötig. Die Vorschau zeigt Hell und Dunkel, volle Breite und Handybreite, App und Anmeldeseite.

- Der Editor warnt bei zu wenig Kontrast. Derselbe Maßstab gilt im Test der Designs.
- Icons ersetzt man einzeln oder mehrere auf einmal über den Dateinamen. Erlaubt ist SVG bis 200 KB ohne Skripte und externe Verweise.
- „Speichern“ schreibt den Ordner. „Standard“ lässt sich öffnen, aber nur unter neuem Namen speichern. Angefangenes bleibt im Browser erhalten.
- Nach dem nächsten Build steht das Design unter „Meine Daten“ zur Wahl.

Editor und Speicherfunktion gibt es nur im Entwicklungsserver, der Build enthält sie nicht.

## Icons

Die 1.413 Icons sind Fluent Emoji von Microsoft (MIT) und liegen als Dateien im Repo. Gespeichert ist nur der Dateiname. Die Auswahl lädt Namen und Bilder erst bei Bedarf. Logos von Zahlungsdiensten fehlen, weil sie Marken sind.

Ein neues Icon braucht eine Datei unter `src/assets/fluent-emoji` und einen Namen in einer Gruppe in `src/lib/iconGroups.ts`. Ein Test vergleicht beides.

## Diagramme

| Auswertung | Termine |
| --- | --- |
| ![Budgets, Ringdiagramm, Zahlungen je Monat und Kostenverlauf im dunklen Thema](images/statistics.png) | ![Monatskalender mit Zahlungen und Kündigungstag](images/agenda.png) |

Die Diagramme sind eigenes SVG und CSS. Der Server liefert Beträge, `lib/rates.ts` rechnet sie bei Bedarf um, `costs.ts` gruppiert sie, `period.ts` berechnet Zeiträume. `MonthBands.svelte` zeigt Einzelheiten eines Monats für Maus, Finger und Tastatur.

## Regeln

- Bedienelemente brauchen eine Beschriftung für Screenreader und müssen per Tastatur gehen. Farbe steht nie allein für eine Bedeutung.
- Farben nur über die Variablen der Designs verwenden, damit jedes Design und beide Themen passen.
- Jede Ansicht muss bei 360 Pixel Breite ohne Querscrollen bedienbar sein, siehe [Handyansicht](images/mobile.png).
- Keine Inline-Skripte und keine `style`-Attribute im Markup, die [Content Security Policy](security.md#schutz-im-browser) blockiert beides. Berechnete Werte über `style:` von Svelte setzen.
- `{@html}` nicht verwenden, Svelte maskiert sonst alle Ausgaben selbst.
