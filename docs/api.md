# API

Die Schnittstelle gehört zur Oberfläche und wird mit ihr zusammen ausgeliefert. Sie ist nicht versioniert.

## Aufruf

Alle Adressen liegen unter `api/`, zum Beispiel `api/contracts/{id}`. Die HTTP-Methode sagt, was passiert. `suspend`, `resume`, `login` und `redeem` sind Aktionen mit eigener Adresse. Die Anmeldung läuft über das Sitzungscookie. Welche Rolle was darf, steht unter [Sicherheit](security.md#rollen).

Mit `?owner=<Konto-ID>` liest eine Anfrage freigegebene Verträge eines anderen Kontos. Das geht bei `GET` unter `contracts`, `statistics`, `agenda` und `calendar`. `layout`, `agendaLayout` und `currency` kommen dabei vom angemeldeten Konto.

Schreibende Anfragen brauchen:

- `Content-Type: application/json` und `X-Vertragsplaner: 1`
- ein JSON-Objekt mit höchstens 32 KiB
- bei vorhandenen Verträgen `revision` mit dem zuletzt gelesenen Wert

```http
POST /api/contracts
Content-Type: application/json
X-Vertragsplaner: 1

{
  "name": "Musik", "start": "2026-01-03", "minor": 1499, "currency": "EUR",
  "provider": "Klangwelt", "tier": "Familie",
  "payment": "2026-01-03", "paymentEvery": {"count": 1, "unit": "month"},
  "renewal": "2027-01-03", "renewalEvery": {"count": 1, "unit": "year"},
  "notice": {"count": 1, "unit": "month"}
}
```

Die Antwort ist `201` mit `{"id": "…"}`. Andere Schreibzugriffe antworten mit `{"ok": true}`, wenn die Tabelle unten nichts anderes nennt.

- Beträge: ganze Zahl in der kleinsten Einheit (`minor`), Währung als drei Großbuchstaben. Ohne `currency` gilt bei Konditionen und Zahlungen `EUR`.
- Datum: `2026-12-28`, Monat: `2026-12`. Ein leerer Text oder `null` bedeutet „nicht gesetzt“.
- Turnus: `count` und `unit` mit `day`, `week`, `month` oder `year`.
- Vorlauf der Erinnerungen: `leadDays` als Liste von Tagen, z. B. `[30, 7]`. Ohne Angabe gilt `[14]`.
- Typen wandelt der Server nicht um. `"1499"` als Betrag ist ein Fehler.

## Konto und Sitzung

| Aufruf | Zweck |
| --- | --- |
| `GET design` | Design der Anmeldeseite, ohne Sitzung |
| `POST login` | `login` (Benutzername oder E-Mail) und `password` |
| `POST logout` | Sitzung beenden |
| `GET account` | `username`, `email`, `role`, `design`, ob ein Kalenderabo besteht (`calendar`), in `shared` die Konten (`id`, `name`), deren Verträge es sehen darf, jeweils mit `reminders`, der Weg der Erinnerungen (`channel` mit `kind` und `address`) und in `reminderRun` der letzte Lauf der Erinnerungen mit `finished` in UTC oder `null`. Admins erhalten dazu `sent` und `failed` |
| `PUT account` | `email`, `username`, `newPassword`, `currentPassword`, immer alle vier als Text. Ein leeres `newPassword` lässt das Passwort unverändert. `currentPassword` prüft der Server nur bei neuer E-Mail oder neuem Passwort |
| `PUT preferences` | eine Einstellung je Anfrage: `layout` (`cards`, `table`), `agendaLayout` (`list`, `calendar`), `design`, `currency`, die Währung der Summen, leer für Summen je Währung, oder `sender`, Name und Anschrift für Kündigungsschreiben |
| `PUT reminders` | `owner`, die `id` aus `shared`, und `reminders`: Erinnerungen an dessen Termine ein- oder ausschalten |
| `PUT channel` | Weg der Erinnerungen: `kind` (`ntfy`, `webhook`, leer für E-Mail) und `address`. Gespeichert wird erst nach einer angenommenen Testnachricht |
| `GET export` | SQLite-Datei des Kontos |

## Rollen, Freigaben und Links

| Aufruf | Zweck |
| --- | --- |
| `GET shares` | `viewers`: Konten (`id`, `name`), die die eigenen Verträge sehen |
| `POST shares` | Freigabe erteilen: `login` mit Benutzername oder E-Mail |
| `DELETE shares/{id}` | Freigabe für dieses Konto beenden |
| `GET users` | nur Admin: `users` mit `role`, `blocked` und `invited` (`by`, `on` in UTC, sonst `null`), dazu offene `invitations` mit `by`, dem einladenden Admin |
| `PUT users/{id}` | nur Admin: `role`, wahlweise `blocked` |
| `DELETE users/{id}` | nur Admin: Konto mit allen Verträgen löschen. Das eigene Konto ergibt `403` |
| `POST users/{id}/reset` | nur Admin: Link für ein neues Passwort an die Adresse des Kontos schicken |
| `POST invitations` | nur Admin: `name`, `role`, `days` (1, 7, 30), `share`, wahlweise `email`. Antwort `201` mit `key`. Mit `email` geht der Link dorthin und `key` ist `null` |
| `DELETE invitations/{id}` | nur Admin: Einladung zurückziehen |
| `POST link` | ohne Sitzung: `key` prüfen, Antwort `purpose` (`invite`, `reset`), `name`, `role` |
| `POST redeem` | ohne Sitzung: `key` und `password`, bei Einladungen auch `email` und `username`. Meldet gleich an |

Die Oberfläche baut aus `key` die Adresse `index.html#invite=<key>`.

## Verträge

| Aufruf | Zweck |
| --- | --- |
| `GET contracts` | alles für die Übersicht: `contracts`, `upcoming`, `labels`, `profiles`, `icons`, `logos`, `templates` und `budgets`, `layout`, `agendaLayout`, `currency`, `sender` des angemeldeten Kontos, `today` und `rates` mit den neuesten Kursen, z. B. `{"day": "2026-12-30", "rates": {"USD": "1.0610"}}`, oder `null` |
| `POST contracts` | Vertrag mit ersten Konditionen anlegen |
| `GET contracts/{id}` | Stammdaten, Zeiträume (`terms`), offene (`open`) und erledigte Zahlungen (`payments`) |
| `PUT contracts/{id}/cancellation` | Kündigung festhalten: `sentOn`, wahlweise `confirmedOn`. Mit `confirmedOn` ist `ends` Pflicht und wird zum Vertragsende |
| `DELETE contracts/{id}/cancellation` | Eintrag zur Kündigung entfernen, das Vertragsende bleibt |
| `PUT contracts/{id}` | Stammdaten ersetzen. Fehlende Felder gelten als leer oder bekommen den Standardwert |
| `DELETE contracts/{id}` | Vertrag mit Verlauf löschen |
| `POST contracts/{id}/suspend` | ab heute pausieren |
| `POST contracts/{id}/resume` | fortsetzen |
| `POST contracts/{id}/terms` | Konditionen ab `from` hinzufügen |
| `PUT contracts/{id}/terms` | Konditionen mit diesem `from` berichtigen |
| `DELETE contracts/{id}/terms` | geplante Konditionen mit diesem `from` zurückziehen |
| `PUT contracts/{id}/payments` | Zahlung zur Fälligkeit `due` eintragen: `status` (`paid`, `skipped`), wahlweise `minor`, `currency`, `coveredUntil`, `paidOn`, `note` |
| `DELETE contracts/{id}/payments` | Eintrag zur Fälligkeit `due` entfernen |

## Einträge und Budgets

`kind` ist `provider`, `paymentMethod`, `category`, `profile` oder `tag`.

| Aufruf | Zweck |
| --- | --- |
| `POST labels` | Eintrag anlegen: `kind`, `name` |
| `PUT labels` | umbenennen oder zusammenführen: `kind`, `from`, `to` |
| `DELETE labels` | löschen: `kind`, `name` |
| `PUT icons` | Icon einer Kategorie oder Zahlungsart: `kind`, `name`, `icon`, leer zum Entfernen |
| `PUT profiles` | Aussehen eines Profils: `name`, `color`, `image` |
| `PUT logos` | Logo eines Anbieters: `name`, `image`, leer zum Entfernen |
| `PUT templates` | Vorlage speichern, Felder wie bei `POST contracts`. Die Tage werden geprüft, aber nicht gespeichert. Derselbe Name ersetzt die Vorlage |
| `DELETE templates` | Vorlage löschen: `name` |
| `PUT budgets` | Monatsbudget setzen: `currency`, `minor`, `category`, leer für alle Verträge |
| `DELETE budgets` | Budget löschen: `currency`, `category` |

## Auswertung und Termine

| Aufruf | Zweck |
| --- | --- |
| `GET statistics/{from}/{to}` | ganze Monate, beide eingeschlossen, höchstens 60. `payments` je Vertrag und Fälligkeit (`day`), `trend` mit den Jahreskosten zum Monatsende, dort ist `day` der Zahlungstag im Monat. `rates` enthält die Kurse dieser Tage. Beträge sind nicht umgerechnet |
| `GET agenda/{month}` | alle Termine eines Monats. Zahlungen haben Betrag und `state`: `paid`, `skipped`, `open`. `null` steht bei geplanten Zahlungen, vor Beginn der Erfassung und bei Fristen |
| `GET calendar` | iCal-Datei, mit `?lang=en` auf Englisch |
| `POST calendar` | Abo-Schlüssel erzeugen, Antwort `201` mit `key`. Ein früherer Schlüssel gilt nicht mehr |
| `DELETE calendar` | Abo beenden |
| `GET calendar/{key}` | iCal-Datei ohne Sitzung |

## Fehler

```json
{"error": {"code": "contract.invalid", "field": "cancelBy"}}
```

`field` steht dabei, wenn das Feld bekannt ist. Die Texte zu den Codes stehen in `frontend/src/lib/api/errors.ts`.

| Status | Code | Ursache |
| --- | --- | --- |
| 400 | `request.https` | Aufruf ohne HTTPS |
| 400 | `request.json` | kein gültiges JSON-Objekt |
| 404 | `request.route` | Pfad unbekannt |
| 401 | `auth.invalid` | Anmeldung falsch |
| 401 | `auth.required` | keine oder abgelaufene Sitzung |
| 403 | `access.denied` | Rolle oder Freigabe reicht nicht |
| 403 | `auth.blocked` | Anmeldung richtig, Konto gesperrt |
| 404 | `user.missing` | Konto gibt es nicht |
| 404 | `contract.not_found` | Vertrag fehlt oder gehört einem anderen Konto |
| 404 | `calendar.missing` | Kalenderadresse gilt nicht mehr |
| 405 | `request.method` | Methode passt nicht zum Pfad |
| 409 | `contract.stale` | Revision fehlt oder ist veraltet |
| 409 | `contract.terms_conflict` | Konditionen oder Pausenstatus lassen die Änderung nicht zu |
| 409 | `label.taken`, `label.missing` | Eintrag gibt es schon oder nicht mehr |
| 409 | `account.taken` | E-Mail oder Benutzername vergeben |
| 409 | `user.last_admin` | der letzte aktive Admin muss bleiben |
| 409 | `mail.unavailable` | `url` oder Mailversand nicht eingerichtet |
| 410 | `link.invalid` | Link abgelaufen, zurückgezogen oder benutzt |
| 413 | `request.size` | mehr als 32 KiB |
| 415 | `request.headers` | Inhaltstyp oder `X-Vertragsplaner` fehlt |
| 422 | `contract.invalid` | ungültiger Wert, auch bei Einträgen und Budgets |
| 422 | `account.invalid`, `account.password` | Kontodaten ungültig, aktuelles Passwort falsch |
| 422 | `share.unknown` | kein anderes Konto mit diesem Namen |
| 422 | `statistics.period`, `agenda.month` | Zeitraum oder Monat ungültig |
| 429 | `auth.limit` | zu viele Versuche, siehe [Sicherheit](security.md#anmeldung) |
| 500 | `server.failure` | unerwarteter Fehler, der Typ steht im PHP-Fehlerprotokoll |
| 502 | `mail.failed` | der Mailserver hat die Mail nicht angenommen |
| 502 | `channel.failed` | die Testnachricht kam nicht an |
