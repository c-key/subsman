# Architektur und Entscheidungen

Stand 28.12.2026 · [V1](v1.md) · [Werkzeuge und Referenzstand](development.md)

## A1 – Kleiner modularer Monolith

KISS, fachliche Modellierung (DDD) und Ports & Adapter statt eines Vollframeworks. Ein gemeinsames Release für PHP und den statischen Svelte-Build, kein Node-Dienst beim Hoster. Die JSON-API bleibt unabhängig von der UI. Abhängigkeiten zeigen zum Kern:

```text
Browser → public/api.php → Kernel → ContractController → Application → Domain
Cron    → bin/console.php → SendReminders → ReminderSchedule / ReminderSender
Infrastructure → implementiert Application-Ports mit PDO/SQLite und PHPMailer
```

`Domain` kennt weder HTTP noch SQL, Container oder Logger. `Application` definiert Ports und orchestriert Fachregeln. `Infrastructure/Bootstrap` verdrahtet den HTTP-Einstieg über PHP-DI, `Installation` öffnet die kontospezifischen Adapter. Der Container wird nicht an Fachklassen weitergereicht. Keine Vertragsdaten, Request-Bodies, Kennwörter oder SMTP-Konfiguration loggen.

## A2 – Verträge und Konsistenz

`Contract` ist das Aggregat, `Day`, `Money` und `Terms` sind Wertobjekte. `POST contracts` erzeugt die ersten Konditionen zum Vertragsbeginn. `PUT contracts/{id}` ändert Stammdaten, nicht Beginn oder Historie. `POST`, `PUT`, `DELETE` auf `contracts/{id}/terms` stehen für neue Konditionen, Korrektur eines vorhandenen Datums und Rücknahme einer zukünftigen Änderung. Beginn und bereits wirksame Konditionen dürfen nicht zurückgezogen werden. Schreibzugriffe auf vorhandene Verträge benötigen die gelesene ganzzahlige Revision; Konflikt bedeutet neu laden, nicht blind wiederholen. Speicherung von Revision und Historie in einer Transaktion.

Schlankes CQRS: `ContractRepository` lädt das Aggregat, `ContractReadModel` liefert SQL-Projektionen für Liste und Agenda. Eine Datenbank pro Konto, kein ORM, kein Event Sourcing oder zweiter synchron zu haltender Lesespeicher. Zentrale Kontendaten getrennt halten. Konto aus der Sitzung bestimmen, nie aus einem Vertragsfeld. [Migration und Rücksicherung](../README.md#datenbankmigrationen).

## A3 – Grenzen und Fehler

Derzeit `Request` mit Header-, Größen- und JSON-Prüfung, `Session` und `HttpError`. API-Vertrag einschließlich 32-KiB-Limit, `error.code`, Statuscodes und SQLite-Download bei Adapterwechsel erhalten. `WithdrawTermsChangeHandler` ist der erste getrennte Schreibfall. Für Anlage, Änderung und Tarifpflege sind Commands vorbereitet; noch delegiert der Controller an `SaveContract`. Nächster Schritt: Eingabemapping in die HTTP-Schicht, je Command ein Handler, alte Pfade erst nach grünen Vertragstests entfernen.

Ziel nach Hazuri: PSR-7/17-Nachrichten und Fabriken, PSR-15-Handler/Middleware und Router am Rand. Erwartete fachliche Alternativen wie Revisionskonflikte schrittweise als typisiertes `Result` mit expliziter Behandlung beider Zweige modellieren. Heute noch Exceptions. Kein pauschales Abfangen technischer Fehler als Fachresultat. Keine Result-Objekte als HTTP-DTO oder Logdaten verwenden.

## A4 – Versand und Betrieb

`notify` läuft ausschließlich per CLI, mit Dateisperre gegen parallele Läufe auf demselben Dateisystem. Erst nach erfolgreichem Versand den Ereignisschlüssel markieren. Bei einem Fehler bleiben bereits markierte Ereignisse erhalten; ein erneuter Lauf kann offene Erinnerungen im Zeitfenster zustellen. Keine Nachholung abgelaufener Termine. Derselbe Schlüssel bleibt auch nach Rücknahme und erneuter Anlage gesperrt. SMTP-Annahme und Datenbankeintrag sind nicht atomar, daher keine Garantie exakt einmaliger Zustellung. Weitere Kanäle künftig über Ports statt im Aggregat.

## A5 – Oberfläche

Svelte mit TypeScript, Vite, lokalem Pico CSS und zentralem API-Client. `App.svelte` koordiniert Sitzung und Ansicht, Features kapseln Anmeldung und Verträge. Sprache im Browser, lokalisierte Fehlercodes statt Auswertung deutscher Fehlermeldungen. Kein CDN oder Offline-Schreibmodell für V1.
