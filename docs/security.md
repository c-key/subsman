# Sicherheit

SubsMan ist für wenige bekannte Personen auf eigenem Webspace gedacht. Es gibt keine öffentliche Registrierung und keine Rolle, die fremde Konten sieht. Wer Zugriff auf die Dateien des Servers hat, kann alle Daten lesen: Die Datenbanken sind nicht verschlüsselt.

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
    key -->|nein| session{Sitzung gültig?}
    session -->|nein| r401[401]
    session -->|ja| db[Datenbank dieses Kontos]
```

`POST login` öffnet die Sitzung und braucht deshalb noch keine. Mit `allow_http_local` entfällt die Prüfung auf HTTPS. Die Einstellung ist nur für den eigenen Rechner gedacht.

## Trennung der Konten

Das Konto kommt immer aus der Sitzung, nie aus einem Feld der Anfrage. Nur beim Kalenderabo bestimmt es der Schlüssel. Danach öffnet SubsMan ausschließlich die Datei dieses Kontos. Eine fremde Vertrags-ID ergibt „nicht gefunden“, weil es sie in dieser Datei nicht gibt.

## Anmeldung

- Passwörter haben 12 bis 72 Bytes und werden mit `password_hash` gespeichert. Längere lehnt SubsMan ab, weil bcrypt den Rest ignorieren würde.
- Falsches Passwort und unbekanntes Konto ergeben dieselbe Antwort. Auch ohne Konto rechnet der Server einen Hash, damit die Antwortzeit nichts verrät.
- Anmeldungen und Änderungen am Konto teilen sich zwölf Versuche in zehn Minuten je IP-Adresse. Auch erfolgreiche zählen.
- Die Sitzung endet nach zwölf Stunden ohne Aufruf. Bei der Anmeldung bekommt sie eine neue Kennung.
- Ein neues Passwort beendet die Sitzungen auf anderen Geräten, weil jede Sitzung am Passwort-Hash hängt.
- Das Cookie ist `Secure`, `HttpOnly` und `SameSite=Strict`.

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

`frame-ancestors` wirkt nur als Header. Bei nginx gelten `.htaccess`-Dateien nicht, dort die drei Header in der Serverkonfiguration setzen.

## Eingaben

- `Input` prüft Typen und wandelt nichts um. Die Fachobjekte prüfen Länge, Format und Grenzen.
- SQL steht in Dateien und bekommt Werte nur als Parameter.
- Links müssen mit `http` oder `https` beginnen.
- Profilbilder sind PNG, JPEG oder WebP, der Server prüft den Inhalt. SVG ist ausgeschlossen, weil es Skripte enthalten kann.
- Psalm verfolgt in der CI, ob Eingaben ungeprüft in Abfragen, Ausgaben oder Pfade gelangen.

## Dateien und Protokolle

- Nur `public/` ist öffentlich. Liegt das Datenverzeichnis im Webverzeichnis, startet die Anwendung im Web nicht.
- Neue Dateien sind nur für den Besitzer lesbar (`umask 0077`), soweit das System das unterstützt.
- Protokolliert wird bei Fehlern nur der Typ. Nie protokollieren: Vertragsdaten, Inhalte von Anfragen, Passwörter, SMTP-Konfiguration, Abo-Schlüssel.
- Mails gehen nur über TLS raus. Ohne TLS bricht der Versand vor dem Verbinden ab.

## Lücke melden

Sicherheitslücken nicht mit Einzelheiten in ein öffentliches Issue schreiben. Hat das Repository unter „Security“ die Schaltfläche „Report a vulnerability“, diesen Weg nutzen. Sonst in einem Issue ohne Einzelheiten um einen vertraulichen Kontakt bitten.
