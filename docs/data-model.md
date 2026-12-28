# Datenmodell

Im Datenverzeichnis liegen eine Datenbank für alle Konten und eine je Konto:

| Datei | Inhalt |
| --- | --- |
| `accounts.sqlite` | Konten, Passwort-Hashes, Anmeldeversuche |
| `user-<Konto-ID>.sqlite` | Verträge, Zahlungen und Einstellungen eines Kontos |
| `notify.lock` | Sperre gegen parallele Läufe von `notify` |
| `mail-outbox/` | Erinnerungen als Dateien, nur mit `mail_transport` = `file` |

## Kontendatenbank

```mermaid
erDiagram
    accounts {
        TEXT id PK "32 Hex-Zeichen, Teil des Dateinamens"
        TEXT email UK
        TEXT hash "password_hash"
        TEXT username UK "freiwillig, ohne Groß- und Kleinschreibung"
        TEXT calendar_hash UK "SHA-256 des Abo-Schlüssels"
    }
    login_attempts {
        TEXT ip PK
        INTEGER expires "Unix-Zeit"
        INTEGER attempts "höchstens 12"
    }
```

## Datenbank eines Kontos

```mermaid
erDiagram
    contracts ||--|{ terms : "Konditionen"
    contracts ||--o{ payments : "erfasste Zahlungen"
    contracts {
        TEXT id PK
        TEXT name
        TEXT start
        TEXT ends
        TEXT payment "erster Zahlungstag"
        TEXT renewal
        TEXT cancel_by
        INTEGER lead_days
        TEXT tracking "manual oder auto"
        TEXT tracked_from
        TEXT suspended_on
        TEXT category
        TEXT profile
        TEXT payment_method
        INTEGER revision
    }
    terms {
        TEXT contract_id PK, FK
        TEXT starts PK
        INTEGER minor
        TEXT currency
        TEXT provider
        TEXT tier
        TEXT decision
        TEXT billing_first "neuer Zahlungsplan"
    }
    payments {
        TEXT contract_id PK, FK
        TEXT due PK
        TEXT status "paid oder skipped"
        INTEGER minor
        TEXT currency
        TEXT covered_until
        TEXT paid_on
        INTEGER automatic
    }
```

Die übrigen Tabellen haben keinen Fremdschlüssel:

| Tabelle | Schlüssel | Weitere Felder |
| --- | --- | --- |
| `labels` | `kind`, `name` | |
| `icons` | `kind`, `name` | `icon`, der Dateiname |
| `profiles` | `name` | `color`, `image` als Data-URL |
| `budgets` | `category` (leer für alle Verträge), `currency` | `minor` pro Monat |
| `preferences` | `name`: `layout`, `agenda`, `design` | `value` |
| `deliveries` | `event_key`, siehe [Erinnerungen](architecture.md#erinnerungen) | `sent_at` |

Das Diagramm zeigt die Felder mit eigener Bedeutung. Dazu kommen die Paare `…_count` und `…_unit` für jeden Turnus sowie Farbe, Notiz, Link und Beschreibung.

- Datumswerte sind Texte wie `2026-12-28`, Beträge ganze Zahlen in der kleinsten Einheit.
- Gelöschte Verträge nehmen Konditionen, Zahlungen und Versandvermerke mit.
- `labels`, `icons`, `profiles` und `budgets` hängen über den Namen an den Verträgen, nicht über einen Fremdschlüssel. Umbenennen und Löschen ändern deshalb alle Stellen in einer Transaktion.
- Nicht gespeichert sind das Ende von Zeiträumen, Fälligkeiten, der Status und angenommene Zahlungen. Sie sind [berechnet](domain.md).

## Migrationen

Jede der beiden Datenbankarten hat fortlaufend nummerierte SQL-Dateien. `PRAGMA user_version` speichert den Stand. Ausstehende Schritte laufen beim Öffnen einer Datenbank in einer Transaktion.

```mermaid
flowchart LR
    open[Datenbank öffnen] --> same{Stand aktuell?}
    same -->|ja| use[verwenden]
    same -->|nein| lock[Schreibsperre<br>Stand erneut lesen]
    lock --> newer{Stand neuer als<br>das Programm?}
    newer -->|ja| refuse[abbrechen<br>Datei unverändert]
    newer -->|nein| run[fehlende Dateien<br>der Reihe nach]
    run -->|Fehler| refuse
    run -->|ok| use
```

| Datei | Änderung |
| --- | --- |
| `accounts/001-accounts` | Konten |
| `accounts/002-login-attempts` | Anmeldeversuche |
| `accounts/003-username` | Benutzername, vorhandene Konten bleiben ohne |
| `accounts/004-calendar` | Schlüssel für das Kalenderabo |
| `user/001-contracts` | Verträge, Konditionen, Versandvermerke |
| `user/002-v1-planning` | Turnus, Verlängerung, Zahlungen, Einordnung. Der frühere Monatsturnus wird übernommen, die Erfassung vorhandener Verträge beginnt am Tag der Migration |
| `user/003-profiles` | Aussehen der Profile |
| `user/004-icons` | Icons |
| `user/005-labels` | Liste der Einträge, Einstellungen |
| `user/006-budgets` | Budgets |

Regeln:

- Es geht nur aufwärts. Zurück führt nur die Sicherung zusammen mit dem alten Programmstand.
- Eine veröffentlichte Migration nicht ändern, sondern die nächste Nummer anlegen. Lücken und doppelte Nummern lehnt der Migrator ab.
- Schlägt eine Migration fehl, bleibt diese Datenbank unverändert. Andere, schon migrierte Datenbanken behalten den neuen Stand.
