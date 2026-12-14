# Teststrategie für SubsMan

Beide Teststile gehören projektweit zur Entwicklung. Die zu prüfende Aussage entscheidet über den Stil, nicht die Anzahl der Testfälle. Für jede Änderung die relevanten Fälle ergänzen; keine Pflicht, dasselbe Verhalten zweimal zu testen.

## Classic / Detroit: Welcher Zustand ist danach sichtbar?

- Fachregeln mit echten Aggregaten und Value Objects testen. Bei Persistenz die realen Adapter mit isoliertem SQLite-Schema und echten Migrationen benutzen.
- Beispiel: Nach einer zurückgezogenen Erhöhung bleiben der bisherige Preis und spätere unabhängige Änderungen erhalten. Nach einem fehlgeschlagenen Schreibvorgang sind Historie und Revision unverändert.
- Auch im Frontend Nutzeraktionen und sichtbare Ergebnisse prüfen, nicht interne Komponentenvariablen.

## London / Mockist: Welche Interaktion ist vertraglich wichtig?

- Abhängigkeiten an Ports ersetzen. Stubs liefern Eingaben, Mocks prüfen relevante Aufrufe, Argumente und bewusst unterlassene Nebenwirkungen.
- Beispiele: Bei veralteter Revision nie speichern. Bei Versandfehler keinen Versandvermerk setzen. Im Frontend für einen abgebrochenen Dialog keine Mutation an die API senden.
- Keine privaten Methoden, SQL-Strings oder Aufrufreihenfolgen ohne fachliche Bedeutung festschreiben. Domänenobjekte nicht durch Mocks ersetzen. Ein Mock-Test ersetzt keinen Integrationstest des Adapters.

## Ausführung und Review

`composer test` führt alle PHPUnit-Tests einschließlich der Integrationstests aus. Die gezielten Beispiele mit `vendor/bin/phpunit --group classic` bzw. `vendor/bin/phpunit --group london` ausführen. Die Gruppen sind keine vollständige Aufteilung der Bestandstests. Zeitpunkte explizit setzen, Daten je Test isolieren, keine echten Mails oder Produktivdaten verwenden. Bei Fehlerkorrekturen einen Regressionstest ergänzen. Für jeden Review die ausgeführten Prüfungen und offenen Lücken nennen.

Frontend: `npm --prefix frontend run verify` prüft Typen und Build, nicht das Verhalten im Browser. Bis ein Browser-Testlauf existiert, die Abnahmeschritte im README manuell ausführen.
