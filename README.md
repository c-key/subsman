# SubsMan

Selbst gehosteter Vertragsplaner für normalen PHP-Webspace. Er zeigt, was Verträge und Abos kosten, wann die nächste Zahlung ansteht und bis wann man kündigen muss. Jedes Konto hat eine eigene Datenbank.

**V1-Kandidat. Die Abnahme mit echtem SMTP-Postfach und Zielhosting steht aus.**

![Übersicht mit farbigen Kacheln, Filtern und Summen](docs/images/contracts.png)

| Verlauf eines Vertrags | Auswertung im dunklen Thema |
| --- | --- |
| ![Farbleiste mit Preiswechseln und Tabelle der Konditionen](docs/images/contract.png) | ![Budgets, Ringdiagramm und Zahlungen je Monat](docs/images/statistics.png) |

Alle Bilder zeigen erfundene Verträge.

## Was es kann

- **Verträge** mit Anbieter, Tarif, Preis, Turnus, Kategorie, Profil und Zahlungsart, als Kacheln oder Tabelle mit Suche und Filtern
- **Preisverlauf** mit vergangenen und geplanten Änderungen
- **Fristen**: letzter Kündigungstag aus Verlängerung und Kündigungsfrist. Das ist eine Planungshilfe und keine Rechtsberatung
- **Zahlungen** bestätigen oder automatisch als bezahlt annehmen
- **Auswertung** und Monatsbudgets, je Währung getrennt oder umgerechnet mit den Referenzkursen der EZB
- **Termine** als Liste, Monatskalender und iCal-Abo ohne Beträge
- **Erinnerungen** per E-Mail, ntfy oder Webhook
- **Mehrere Konten** mit Rollen: Einladung per Link, eigene Verträge anderen Konten nur zum Ansehen freigeben
- Deutsch und Englisch, hell und dunkel, eigene Designs mit Farben und Icons

Den genauen Umfang und die Pläne danach beschreibt [V1-Umfang und Abnahme](docs/v1.md).

## Auf dem Webspace installieren

Der Hoster braucht PHP 8.5.x oder 8.6.x mit `mbstring` und `pdo_sqlite` (SQLite ab 3.35) und HTTPS. SSH, Node.js und ein Datenbankserver sind nicht nötig.

```sh
composer install
npm --prefix frontend ci
composer bundle
```

Das legt alles, was der Hoster braucht, unter `build/release/subsman.zip` ab. Weiter geht es mit der [Installation](docs/hosting.md).

## Lokal ausprobieren

Zusätzlich nötig: Composer und Node.js ab 22.12. Die Schritte stehen unter [Entwicklung einrichten](docs/development.md#einrichten). Nur die Oberfläche mit Beispieldaten, ohne PHP und Anmeldung, zeigt:

```sh
npm --prefix frontend ci
npm --prefix frontend run designer
```

## Dokumentation

| Für den Betrieb | Für die Entwicklung |
| --- | --- |
| [Installation](docs/hosting.md) | [Architektur](docs/architecture.md) |
| [Konfiguration, Sicherung, Fehlersuche](docs/operations.md) | [Fachregeln](docs/domain.md) |
| [Sicherheit](docs/security.md) | [Datenmodell](docs/data-model.md) und [API](docs/api.md) |
| [V1-Umfang und Abnahme](docs/v1.md) | [Oberfläche und Designs](docs/frontend.md) |
| | [Entwicklung und Regeln](docs/development.md), [Teststrategie](docs/testing.md) |

## Einsatz von KI

Die Anwendung wurde großteils mit KI entwickelt, und auch die Doku wurde zu Großteilen mit KI generiert.
Auch in der übrigen Entwicklung setzen wir KI ein. Jeder Code, ob nur ein Snippet oder ein
größerer Block, wird dabei **immer** von den Entwicklern überprüft, bevor er ins Projekt kommt.

## Use of AI

The application was largely developed with AI, and the documentation was also largely generated with AI.
We use AI in the rest of development as well. Every piece of code, whether just a snippet or a
larger block, is **always** reviewed by the developers before it goes into the project.

## Lizenz

MIT, siehe [LICENSE](LICENSE). Lizenzen fremder Bestandteile, auch der Icons, stehen in [THIRD-PARTY-NOTICES.md](THIRD-PARTY-NOTICES.md).
