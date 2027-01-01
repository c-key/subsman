# Sicherheit

SubsMan ist für wenige bekannte Personen auf eigenem Webspace gedacht. Es gibt keine öffentliche Registrierung, neue Konten entstehen über [Einladungen](#einladungen) oder die Kommandozeile. Wer Zugriff auf die Dateien des Servers hat, kann alle Daten lesen und jedes Passwort ersetzen: Die Datenbanken sind nicht verschlüsselt.

## Prüfungen je Anfrage

```mermaid
flowchart TD
    request[Anfrage] --> headers{Header, Größe<br>und JSON gültig?}
    headers -->|nein| r400[400, 413 oder 415]
    headers -->|ja| design{GET design?}
    design -->|ja| public[Name des Designs]
    design -->|nein| https{HTTPS?}
    https -->|nein| r400b[400 request.https]
    https -->|ja| key{Kalenderadresse?}
    key -->|ja| hash{Schlüssel bekannt?}
    hash -->|nein| r404[404]
    hash -->|ja| ics[nur Namen und Termine]
    key -->|nein| session{Sitzung gültig,<br>Konto nicht gesperrt?}
    session -->|nein| r401[401]
    session -->|ja| owner{owner angegeben?}
    owner -->|nein| role{Rolle darf<br>die Route?}
    owner -->|ja| shared{Freigabe vorhanden<br>und nur Lesen?}
    role -->|nein| r403[403]
    shared -->|nein| r403
    role -->|ja| db[Datenbank dieses Kontos]
    shared -->|ja| other[Datenbank des Eigentümers]
```

`POST login`, `POST link` und `POST redeem` brauchen keine Sitzung. Für sie gilt das Limit der [Anmeldung](#anmeldung). Mit `allow_http_local` entfällt die Prüfung auf HTTPS. Die Einstellung ist nur für den eigenen Rechner gedacht.

## Trennung der Konten

Das angemeldete Konto kommt immer aus der Sitzung, nie aus einem Feld der Anfrage. Nur beim Kalenderabo bestimmt es der Schlüssel. Ohne Freigabe öffnet SubsMan ausschließlich die Datei dieses Kontos. Eine fremde Vertrags-ID ergibt „nicht gefunden“, weil es sie in dieser Datei nicht gibt.

Mit einer Freigabe darf ein Konto die Datei des Eigentümers lesen. Der Server prüft die Freigabe bei jeder Anfrage. Jeder Schreibzugriff und der Export sind dabei gesperrt, auch für Admins.

## Rollen

| | Viewer | Editor | Admin |
| --- | --- | --- | --- |
| freigegebene Verträge ansehen | ja | ja | ja |
| eigene Kontodaten und Ansicht ändern | ja | ja | ja |
| Erinnerungen an freigegebene Verträge einschalten, ntfy oder Webhook wählen | ja | ja | ja |
| eigene Verträge verwalten, exportieren, abonnieren | nein | ja | ja |
| eigene Verträge freigeben | nein | ja | ja |
| Konten einladen, sperren, löschen, Rolle ändern | nein | nein | ja |
| Mail zum Zurücksetzen des Passworts auslösen | nein | nein | ja |

`RouteAccess` führt auf, was erlaubt ist. Eine neue Route ist deshalb für Viewer und in fremden Verträgen gesperrt, bis sie dort steht. Die Oberfläche blendet nur aus, was der Server ohnehin ablehnt.

- Admins sehen weder Verträge noch Freigaben anderer Konten. Eine Freigabe erteilt nur das Konto, dem die Verträge gehören.
- Eine Freigabe zeigt alles: Beträge, Notizen, Zahlungen und Budgets. Schaltet der andere Erinnerungen ein, gehen Name und Termine der Verträge auch an seine E-Mail-Adresse oder den Weg, den er gewählt hat.
- Wann Erinnerungen zuletzt liefen, sieht jedes Konto. Die Anzahl der Erinnerungen und Fehler sehen nur Admins, weil sie alle Konten betrifft.
- Sperren wirkt beim nächsten Aufruf. Kalenderabo, Erinnerungen, Freigaben und Links zum Zurücksetzen gelten dann nicht mehr.
- Löschen entfernt das Konto, seine Datenbankdatei, Freigaben in beide Richtungen, offene Links und das Kalenderabo. Lässt sich die Datei nicht löschen, bleibt auch das Konto. In älteren Sicherungen sind die Daten weiter enthalten.
- Das eigene Konto kann ein Admin im Browser nicht löschen, das muss ein anderer Admin tun.
- Den letzten aktiven Admin kann niemand sperren, löschen oder herabstufen.
- Wer Verträge freigeben darf, kann über das Eingabefeld herausfinden, ob es ein Konto mit einem bestimmten Benutzernamen oder einer E-Mail gibt.

## Einladungen

Der Link enthält einen Schlüssel mit 256 Bit. Er steht hinter `#`, deshalb sendet ihn der Browser nicht mit der Adresse und er fehlt im Zugriffsprotokoll. Gespeichert ist nur sein SHA-256-Hash.

- Ein Link gilt einmal und 1, 7 oder 30 Tage. Admins können ihn vorher zurückziehen.
- Verliert der einladende Admin seine Rolle oder wird gesperrt, gelten seine Einladungen nicht.
- Rolle und Freigabe stehen in der Einladung und nicht im Link. Wer ihn einlöst, kann sie nicht ändern.
- Wer den Link kennt, kann ihn einlösen. Ihn deshalb nur an die eingeladene Person schicken.
- Gibt der Admin eine E-Mail-Adresse an, schickt SubsMan den Link dorthin und zeigt ihn nicht an. Die Adresse wird nicht gespeichert. Nimmt der Mailserver die Mail nicht an, zieht SubsMan die Einladung zurück.
- Am neuen Konto steht, welcher Admin es wann eingeladen hat. Das sehen nur Admins. Wird der einladende Admin gelöscht, bleibt sein Name vom Zeitpunkt des Einlösens stehen. Konten von der Kommandozeile haben keine Angabe.

## Vergessenes Passwort

```mermaid
sequenceDiagram
    participant A as Admin
    participant S as SubsMan
    participant P as Person
    A->>S: Passwort zurücksetzen
    S->>P: Mail mit Link an die Adresse des Kontos
    S-->>A: „Der Link ist unterwegs“
    P->>S: Link öffnen, neues Passwort setzen
    S-->>P: angemeldet, andere Sitzungen beendet
```

- Der Admin sieht den Link nicht und kann die E-Mail anderer Konten nicht ändern. So kommt er in der Oberfläche nicht an ein fremdes Konto.
- Der Link gilt einen Tag und einmal. Ein neuer Link, geänderte Kontodaten oder eine Sperre machen ihn ungültig. Bis zum Einlösen gilt das alte Passwort.
- Die Adresse im Link kommt aus `url` in der Konfiguration und nicht aus der Anfrage. Sonst ließe sich mit einer gefälschten Adresse ein Link zu einem fremden Server verschicken.
- Mit Zugriff auf den Server geht es auch über `reset-link`, siehe [Befehle](operations.md#befehle).

## Anmeldung

- Passwörter haben 12 bis 72 Bytes und werden mit `password_hash` gespeichert. Längere lehnt SubsMan ab, weil bcrypt den Rest ignorieren würde.
- Falsches Passwort und unbekanntes Konto ergeben dieselbe Antwort. Auch ohne Konto rechnet der Server einen Hash, damit die Antwortzeit nichts verrät.
- „Dieses Konto ist gesperrt“ erscheint nur nach dem richtigen Passwort.
- Anmeldungen, Änderungen am Konto und Aufrufe von Einladungs- und Passwortlinks teilen sich zwölf Versuche in zehn Minuten je IP-Adresse. Auch erfolgreiche zählen.
- Die Sitzung endet nach zwölf Stunden ohne Aufruf. Bei der Anmeldung bekommt sie eine neue Kennung.
- Ein neues Passwort beendet die Sitzungen auf anderen Geräten, weil jede Sitzung am Passwort-Hash hängt.
- Das Cookie ist `Secure`, `HttpOnly` und `SameSite=Strict`. Der Browser schickt es nur an `api/`.

## Kalenderabo

Kalenderprogramme können sich nicht anmelden, deshalb steht ein Schlüssel mit 256 Bit in der Adresse.

- Er erlaubt nur, Vertragsnamen und Termine zu lesen. Beträge sind nicht enthalten.
- Gespeichert ist nur sein SHA-256-Hash. Die Oberfläche zeigt die Adresse deshalb nur einmal.
- Das Zugriffsprotokoll des Webservers enthält die Adresse vollständig. Ein Kalenderdienst im Internet kennt sie ebenfalls.
- Ein neues Passwort beendet das Abo nicht. „Neue Abo-Adresse erstellen“ und „Abo beenden“ tun das.

## Schutz im Browser

| Mittel | Wogegen |
| --- | --- |
| Content Security Policy im Build, nur eigene Skripte und Styles | eingeschleuste Skripte |
| `frame-ancestors 'none'` in `public/.htaccess` und an der API | Einbettung in fremde Seiten |
| `X-Vertragsplaner` und JSON als Pflicht, dazu `SameSite=Strict` | Anfragen, die fremde Seiten auslösen (CSRF) |
| `X-Content-Type-Options: nosniff` | falsch erkannte Dateitypen |
| `Cache-Control: no-store` an der API | Vertragsdaten im Zwischenspeicher |

`frame-ancestors` wirkt nur als Header. Bei nginx gelten `.htaccess`-Dateien nicht, dort die drei Header in der Serverkonfiguration setzen und alles unter `/api/` an `api/index.php` geben.

## Eingaben

- `Input` prüft Typen und wandelt nichts um. Die Fachobjekte prüfen Länge, Format und Grenzen.
- SQL steht in Dateien und bekommt Werte nur als Parameter.
- Links müssen mit `http` oder `https` beginnen.
- Profilbilder und Logos sind PNG, JPEG oder WebP, der Server prüft den Inhalt. SVG ist ausgeschlossen, weil es Skripte enthalten kann.
- Psalm verfolgt in der CI, ob Eingaben ungeprüft in Abfragen, Ausgaben oder Pfade gelangen.
- OWASP ZAP greift in der CI die API einer Testinstallation an, siehe [Sicherheitsscan](testing.md#sicherheitsscan-mit-owasp-zap).

## Dateien und Protokolle

- Nur `public/` ist öffentlich. Liegt das Datenverzeichnis im Webverzeichnis, startet die Anwendung im Web nicht.
- Neue Dateien sind nur für den Besitzer lesbar (`umask 0077`), soweit das System das unterstützt.
- Protokolliert wird bei Fehlern nur der Typ. Nie protokollieren: Vertragsdaten, Inhalte von Anfragen, Passwörter, SMTP-Konfiguration, Abo-Schlüssel, Adressen von ntfy und Webhooks, Einladungs- und Passwortlinks.
- Mails gehen nur über TLS raus. Ohne TLS bricht der Versand vor dem Verbinden ab.

## ntfy und Webhook

Die Adresse trägt jedes Konto selbst ein. Damit niemand über SubsMan das interne Netz des Servers erreicht, gelten diese Regeln:

- Nur HTTPS mit gültigem Zertifikat, keine Zugangsdaten in der Adresse, keine Weiterleitungen.
- SubsMan löst den Namen auf und bricht ab, wenn eine der IPv4-Adressen nicht öffentlich ist. Die Verbindung geht an die geprüfte Adresse, eine zweite Auflösung gibt es nicht. IPv6 wird nicht genutzt.
- Die Antwort liest SubsMan nicht. Die Oberfläche erfährt nur, ob der Empfänger die Nachricht angenommen hat.

Der Empfänger erfährt Namen und Termine der Verträge, bei freigegebenen auch den Eigentümer. Ein ntfy-Thema auf einem öffentlichen Server kann jeder lesen, der seinen Namen kennt. Die Adresse steht in der Datenbank des Kontos und damit auch im Export.

## Kursdienst

Nur `rates` auf der Kommandozeile fragt den Kursdienst ab. Die Anfrage enthält den Zeitraum und sonst nichts, auch nicht die benutzten Währungen. SubsMan verlangt HTTPS, folgt keinen Weiterleitungen, liest höchstens 2 MB und speichert nur gültige Tage, Währungen und Kurse.

## Lücke melden

Sicherheitslücken nicht mit Einzelheiten in ein öffentliches Issue schreiben. Hat das Repository unter „Security“ die Schaltfläche „Report a vulnerability“, diesen Weg nutzen. Sonst in einem Issue ohne Einzelheiten um einen vertraulichen Kontakt bitten.
