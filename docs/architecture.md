# Architektur

SubsMan ist ein kleiner modularer Monolith: PHP ohne Vollframework, SQLite-Dateien und eine statisch gebaute Svelte-Oberfläche. Alles zusammen ist ein Release. Der Hoster braucht nur PHP, keinen Node-Dienst und keinen Datenbankserver.

## Überblick

```mermaid
flowchart LR
    user([Person]) --> browser[Browser<br>Svelte-Oberfläche]
    calendar([Kalenderprogramm]) -->|Schlüssel in der Adresse| api
    browser -->|JSON über HTTPS| api[public/api/index.php]
    cron([Cronjob]) --> cli[bin/console.php]
    api --> app[Anwendung in src/]
    cli --> app
    app --> accounts[(accounts.sqlite<br>Konten, Rollen, Freigaben,<br>Kurse)]
    app --> one[(user-….sqlite<br>eine Datei je Konto)]
    app -->|Erinnerung, Einladung,<br>neues Passwort| mail[SMTP-Server<br>oder Dateien]
    app -->|Erinnerung auf Wunsch| channel[ntfy oder Webhook]
    cli -->|täglich| rates[Rates<br>Kurse der EZB]
```

Es gibt zwei Einstiege: `public/api/index.php` für Browser und Kalenderprogramme, `bin/console.php` für Verwaltung und Cron.

## Schichten

Ein Pfeil bedeutet „darf verwenden“. `composer quality:layers` prüft die Pfeile mit Deptrac bei jedem Push.

```mermaid
flowchart TD
    composition["Zusammenbau<br>public/, bin/, Kernel, Installation, Bootstrap, Sqlite"]
    presentation["Presentation<br>Routen, Controller, Ein- und Ausgabe"]
    infrastructure["Infrastructure<br>Persistence, Mail und Rates"]
    application["Application<br>Handler, Lesesichten, Ports"]
    domain["Domain<br>Vertrag, Konditionen, Termine, Geld"]
    composition --> presentation
    composition --> infrastructure
    presentation --> application
    infrastructure --> application
    application --> domain
```

Der Zusammenbau darf alle Schichten verwenden. `Presentation` und `Infrastructure` dürfen auch `Domain` verwenden, einander aber nicht.

| Schicht | Aufgabe | Darf nicht |
| --- | --- | --- |
| `Domain` | Regeln für Termine, Konditionen, Beträge | HTTP, SQL, Logger oder Container kennen |
| `Application` | ein Handler je Schreibfall, Lesesichten, Ports als Schnittstellen | wissen, wie gespeichert oder verschickt wird |
| `Infrastructure` | Ports mit PDO/SQLite, PHPMailer, HTTP und Dateien umsetzen | Fachregeln enthalten |
| `Presentation` | JSON prüfen und umwandeln, Fehler in Statuscodes übersetzen | SQL ausführen |

Die Ports liegen unter `src/Application/Port`: Repositories für Verträge, Zahlungen, Einträge, Budgets, Einstellungen, Konten, Freigaben, Links, Kalenderschlüssel und Kurse, dazu `ReminderSchedule`, `MailSender` und `RateSource`.

## Weg einer Änderung

Beispiel: Ein Preis wird geändert.

```mermaid
sequenceDiagram
    participant B as Browser
    participant K as Kernel
    participant C as ContractController
    participant H as ChangeTermsHandler
    participant V as Contract
    participant R as SqliteContractRepository
    B->>K: PUT contracts/{id}/terms mit revision 7
    K->>K: HTTPS, Header, Größe, Sitzung, Rolle
    K->>C: Datenbank des angemeldeten Kontos
    C->>C: JSON in Terms umwandeln
    C->>H: ChangeTermsCommand
    H->>R: Vertrag laden
    alt gespeicherte Revision ist nicht 7
        H-->>B: 409 contract.stale
    else
        H->>V: schedule()
        V->>V: Fachregeln prüfen
        H->>R: speichern
        R->>R: Transaktion, Revision 8
        R-->>B: 200 ok
    end
    B->>K: GET contracts und GET contracts/{id}
```

Jeder Schreibzugriff auf einen vorhandenen Vertrag nennt die gelesene Revision. Das gilt auch für Zahlungen, Pausieren und Löschen. Der Handler vergleicht sie, das `UPDATE` prüft sie ein zweites Mal. So überschreibt ein altes Browserfenster keine neueren Daten. Bei `contract.stale` neu laden, nicht blind wiederholen.

## Lesen

Vier Klassen bauen ihre Antworten aus den geladenen Verträgen, nicht aus eigenen SQL-Abfragen:

| Klasse | Liefert |
| --- | --- |
| `ContractViews` | Übersicht, Terminliste, iCal-Termine |
| `MonthView` | alle Termine eines Monats für den Kalender |
| `CostViews` | Zahlungen je Fälligkeit und Verlauf der laufenden Kosten |
| `PaymentLedger` | offene, erfasste und angenommene Zahlungen eines Vertrags |

Termine berechnet nur `Domain`. Eine SQL-Projektion bräuchte dieselbe Kalenderlogik ein zweites Mal.

## Erinnerungen

```mermaid
sequenceDiagram
    participant C as Cronjob
    participant N as console.php notify
    participant S as SendReminders
    participant D as Datenbank des Kontos
    participant M as Versand
    C->>N: stündlich
    N->>N: Sperrdatei, zweiter Lauf endet sofort
    loop jedes nicht gesperrte Konto, eigene und gewünschte freigegebene Verträge
        N->>S: E-Mail und heutiges Datum
        S->>D: Termine mit erreichtem Vorlauf
        loop jeder Termin ohne Vermerk
            S->>M: senden
            M-->>S: angenommen
            S->>D: Schlüssel und Vorlauf vermerken
        end
    end
    N->>N: Ergebnis des Laufs speichern
    N-->>C: Code 0, bei einem Fehler 1
```

`ReminderRunner` geht die Konten durch. Ein Fehler bei einem Konto hält die anderen nicht auf. Bei freigegebenen Verträgen liest `SendReminders` die Termine aus der Datenbank des Eigentümers, der Vermerk steht in der des Empfängers. Der Vermerk folgt erst nach erfolgreichem Versand. Bricht der Lauf dazwischen ab, kommt die Erinnerung ein zweites Mal.

Für `SendReminders` ist jeder Weg ein `MailSender`. `ChannelMailSender` schickt an ntfy oder den Webhook des Kontos und bei einem Fehler an die E-Mail-Adresse. Mit `mail_transport` auf `file` landen auch diese Nachrichten als Dateien im Postausgang.

Der Schlüssel hat die Form `Vertrag:Art:Datum:Zusatz`. Sein Format und die deutschen Bezeichnungen der Art nicht ändern, sonst verschickt SubsMan alte Erinnerungen erneut.

## Fehler

Erwartete Fachfehler sind Exceptions. `HttpError::fromException` ordnet ihnen einen Statuscode und einen Fehlercode zu, die Oberfläche übersetzt den Code. Unbekannte Fehler ergeben `500 server.failure`. Ins Protokoll kommt nur der Typ, weil Meldungen Vertragsdaten oder Pfade enthalten können.

## Entscheidungen

| Entscheidung | Grund | Folge |
| --- | --- | --- |
| Eine SQLite-Datei je Konto | Konten sind auf Dateiebene getrennt, der Export ist eine Datei | Migrationen laufen je Datei, Auswertungen über mehrere Konten gibt es nicht |
| Pfade wie `api/contracts/{id}` | Ressource und HTTP-Methode sind an der Adresse und im Zugriffsprotokoll zu erkennen | Apache braucht `mod_rewrite`, ein anderer Webserver eine eigene Regel |
| Termine berechnen statt speichern | ein ausgefallener Cronjob verschiebt nichts, Berichtigungen wirken überall | jede Übersicht rechnet neu |
| Erfasste Zahlungen kopieren Preis und Tarif | eine spätere Berichtigung ändert keine bestätigte Zahlung | Beträge stehen zweimal in der Datenbank |
| Kurse per Cron speichern statt bei Bedarf abfragen | der Browser spricht nur mit SubsMan, ein Ausfall des Kursdienstes stört niemanden | Kurse sind bis zu einen Tag alt |
| Umrechnen in der Oberfläche | die API liefert unveränderte Beträge, die Wahl wirkt ohne neue Abfrage | andere Programme müssen selbst umrechnen |
| SQL in eigenen Dateien unter `sql/` | Abfragen sind ohne PHP lesbar und einzeln prüfbar | der Hoster braucht den Ordner `sql/` |
| Kein ORM, kein Event Sourcing | neun Tabellen je Konto rechtfertigen beides nicht | Zuordnung in kleinen Mapper-Klassen |
| Exceptions statt `Result`-Typ | alle Aufrufer brechen bei einem Konflikt ab | nur ein Rückgabeweg |
| Dependency Injection nur am Einstieg | PHP-DI verdrahtet `Kernel`, `Installation` und Logger | alles andere entsteht mit `new` |
| Diagramme als eigenes SVG und CSS | keine Bibliothek, passt zur Content Security Policy | neue Diagrammarten sind Handarbeit |
| Neue Konten nur über Einladung oder Kommandozeile | keine öffentliche Registrierung zu schützen | das erste Konto braucht die Kommandozeile |
| Freigabe gilt für alle Verträge eines Kontos | der Server öffnet einfach die andere Datei, jede Leseansicht funktioniert unverändert | einzelne Verträge lassen sich nicht freigeben |
| Rechte zentral in `RouteAccess` als Liste des Erlaubten | eine vergessene Route ist gesperrt statt offen | neue Leserouten für Viewer dort eintragen |

## Ordner

| Pfad | Inhalt |
| --- | --- |
| `public/` | einziger öffentlicher Ordner: `api/index.php`, zwei `.htaccess` und der Build der Oberfläche |
| `bin/console.php` | `add-user`, `set-username`, `set-role`, `remove-user`, `reset-link`, `migrate`, `notify`, `rates` |
| `src/` | PHP nach den Schichten oben |
| `sql/` | Abfragen und nummerierte Migrationen |
| `frontend/` | Oberfläche, Design-Editor, Vitest und Browsertests |
| `tests/` | PHPUnit |
| `tools/bundle.php` | stellt das Paket für den Hoster zusammen |
| `build/` | Ergebnisse und Berichte, nicht versioniert |
