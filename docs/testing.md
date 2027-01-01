# Teststrategie

Beide Teststile gehören zur Entwicklung. Die zu prüfende Aussage entscheidet über den Stil. Dasselbe Verhalten nicht doppelt testen.

## Classic / Detroit: Welcher Zustand ist danach sichtbar?

- Fachregeln mit echten Aggregaten und Wertobjekten testen, Persistenz mit den echten Adaptern, einer isolierten SQLite-Datei und den echten Migrationen.
- Beispiel: Nach einer zurückgezogenen Erhöhung bleiben der bisherige Preis und spätere Änderungen erhalten. Nach einem fehlgeschlagenen Schreibvorgang sind Historie und Revision unverändert.
- Im Frontend sichtbare Ergebnisse prüfen, nicht Komponentenvariablen.

## London / Mockist: Welche Interaktion ist wichtig?

- Abhängigkeiten an Ports ersetzen. Mocks prüfen Aufrufe, Argumente und bewusst unterlassene Nebenwirkungen.
- Beispiele: Bei veralteter Revision nie speichern. Bei einem Versandfehler keinen Versandvermerk setzen.
- Keine privaten Methoden, SQL-Texte oder bedeutungslosen Aufrufreihenfolgen festschreiben. Domänenobjekte nicht mocken. Ein Mock-Test ersetzt keinen Integrationstest des Adapters.

## Welcher Test wohin gehört

```mermaid
flowchart TD
    start{Was soll der Test<br>beweisen?}
    start -->|Regel für Termine,<br>Fristen, Beträge| domain[PHPUnit mit echten<br>Fachobjekten]
    start -->|Speichern, Laden,<br>Migration| sqlite[PHPUnit mit SQLite-Datei]
    start -->|Statuscode, Anmeldung,<br>Sitzung| http[PHPUnit über HTTP-Schnittstelle<br>oder Kernel]
    start -->|Rechnen und Umwandeln<br>in der Oberfläche| vitest[Vitest]
    start -->|Ablauf über mehrere<br>Ansichten| browser[Playwright]
```

| Ort | Inhalt |
| --- | --- |
| `tests/` | Rechte je Route und Rolle, Einladungen, Kalender, Konditionen, Zahlungen, Kurse, Grenzwerte, Migrationen, Konten, Versand, die HTTP-Schnittstelle und über den `Kernel` Anmeldung, Sitzung und Trennung der Konten |
| `frontend/src/**/*.test.ts` | Beträge, Umrechnung, Filter, Sortierung, Summen, Reihen und Zeiträume der Diagramme, Budgetnutzung, Gruppen der Agenda, Wochen des Monatskalenders, Umwandlung der Formulare, Icons, Variablen und Kontraste der Designs |
| `frontend/e2e/` | Abläufe im Browser gegen eine Wegwerf-Installation unter `build/e2e`, der Design-Editor gegen den Entwicklungsserver. Mit `E2E_SLOT=1` bis `9` bekommt ein Lauf eigene Ports und Daten, so laufen mehrere Teile gleichzeitig |
| `frontend/designer/*.test.ts` | Lesen, Schreiben und Speichern von Designs, Prüfung der SVG-Dateien |

Die Browsertests decken ab: Anlage bis Löschen mit Konditionshistorie, Zahlungen, Trennung zweier Konten mit fremder Vertrags-ID und Export, veraltete Revision, Suche nach Betrag und Einträgen, Filter mit mehreren Werten, Dialog mit angefangenen Eingaben, Auswahl bisheriger Einträge, Umbenennen, Zusammenführen, Anlegen und Löschen, Tabs der Eintragsverwaltung mit angefangenen Eingaben, Tabellenansicht und Design je Konto, pausierte Verträge, Preisleiste, Diagramme mit Einzelheiten und Zeitraum, Budgets, Umrechnung der Summen mit erfundenen Kursen, Umschalten zwischen Terminliste und Monatskalender, Kalenderabo ohne Sitzung samt Erneuern und Beenden, Icons, Farbe und Bild je Profil, Kontomenü, Einladung mit Freigabe, Ansicht als Viewer, Wechsel zwischen eigenen und freigegebenen Verträgen, Sperren und Löschen von Konten, neues Passwort über den Link aus der Mail, Rollenwechsel, geänderte Kontodaten mit Abmeldung anderer Geräte, Sprache, Thema, 360 Pixel Breite, zweimaliges `notify` mit Datei-Adapter und Verstöße gegen die Content Security Policy.

`tests/AccessTest.php` ruft jede Route mit jeder Rolle auf, auch in fremden Verträgen mit und ohne Freigabe.

`tests/ReminderRunTest.php` prüft einen Lauf über mehrere Konten: Vorläufe, freigegebene Verträge, gesperrte Konten und fehlgeschlagenen Versand.

`tests/KernelTest.php` prüft, was die Browsertests nicht prüfen: Sperre ab dem 13. Anmeldeversuch, Ende der Sitzung nach zwölf Stunden ohne Aufruf und die Pflicht zu HTTPS. Jeder dieser Tests läuft in einem eigenen Prozess mit einer Installation im temporären Ordner, weil PHP je Prozess nur eine Sitzung führt.

PHPUnit scheitert auch bei Warnungen und Hinweisen von PHP. Beim letzten Mutationslauf blieben Änderungen übrig, die nur Meldungstexte, ungenutzte Standardwerte oder gleichwertigen Code betreffen.

Nicht automatisch geprüft: SMTP-Zustellung, das Abo in einem echten Kalenderprogramm, Cron, Kursabruf und HTTPS auf dem Zielhosting. Die Schritte dafür stehen in der [Abnahme](v1.md#stand-der-freigabe).

Die CI führt die Browsertests zweimal aus, mit dem Server von PHP und mit Apache (`tools/apache`). Der Lauf mit Apache prüft auch `public/.htaccess` und `public/api/.htaccess`.

## Sicherheitsscan mit OWASP ZAP

Der Workflow „Security scan“ läuft jede Nacht, bei Pull Requests nach `main` und von Hand über „Run workflow“. Er startet SubsMan mit Testkonten in einem Container mit Apache und PHP 8.5 (`tools/apache`). GitHub startet nächtliche Läufe und Läufe von Hand nur, wenn der Workflow auf `main` liegt.

```mermaid
flowchart LR
    apache[SubsMan<br>mit Apache] --> record[record.mjs ruft jede<br>Route einmal auf]
    record --> har[(requests.har)]
    har --> zap[ZAP greift jede<br>Anfrage an]
    zap --> result[result.mjs zählt Funde<br>und Serverfehler]
    result --> report[(Artefakt zap)]
```

- `tools/zap/record.mjs` meldet sich an und schreibt gültige Anfragen auf. ZAP ersetzt darin Felder, Parameter und Teile der Adresse durch Angriffe. Eine Route, die dort fehlt, greift ZAP nicht an.
- Zwei Trigger in der Testdatenbank schalten die Grenze für Anmeldeversuche und das Hochzählen der Revision ab. Sonst bekäme ZAP fast nur Absagen. Beide Regeln prüfen `tests/KernelTest.php` und die Browsertests.
- Nicht angegriffen werden `POST logout` und bei `PUT account` das Speichern, weil beides die Sitzung beendet. Skripte in der Oberfläche prüft ZAP nicht.
- Der Lauf scheitert bei einem Fund mit hohem Risiko, bei einem Serverfehler (Status 500), wenn eine Sitzung während des Scans endet oder ZAP die API nicht erreicht. Funde mit mittlerem und niedrigem Risiko sind informativ.
- Geprüfte Fehlalarme stehen mit Begründung als `alertFilter` in `tools/zap/plan.yaml`.
- Die Übersicht steht am Lauf, `report.html` und das Serverprotokoll liegen im Artefakt `zap`. Darin sind nur Testdaten.

Der Scan ist nur für die Wegwerf-Installation gedacht. ZAP legt Einträge an, ändert und löscht sie.

## Regeln

Zeitpunkte explizit setzen, Daten je Test isolieren, keine echten Mails oder Produktivdaten verwenden. Bei Fehlerkorrekturen einen Regressionstest ergänzen. Im Review die ausgeführten Prüfungen und offenen Lücken nennen. Die Gruppen `classic` und `london` (`vendor/bin/phpunit --group london`) enthalten Beispiele, nicht alle Tests.
