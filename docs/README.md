# Dokumentation

| Frage | Seite |
| --- | --- |
| Was kann SubsMan, was fehlt bis zur Freigabe? | [V1-Umfang und Abnahme](v1.md) |
| Wie kommt es auf meinen Webspace? | [Installation beim Shared-Hoster](hosting.md) |
| Wie sichere, aktualisiere und konfiguriere ich es? | [Betrieb](operations.md) |
| Wie rechnet SubsMan Termine, Fristen und Kosten? | [Fachregeln](domain.md) |
| Wie ist das Programm aufgebaut und warum so? | [Architektur](architecture.md) |
| Welche Tabellen gibt es? | [Datenmodell](data-model.md) |
| Welche Aufrufe und Fehlercodes hat die Schnittstelle? | [API](api.md) |
| Wie ist die Oberfläche gebaut, wie entsteht ein Design? | [Oberfläche](frontend.md) |
| Was schützt Konten und Daten? | [Sicherheit](security.md) |
| Wie richte ich die Entwicklung ein, welche Regeln gelten? | [Entwicklung](development.md) |
| Welcher Test gehört wohin? | [Teststrategie](testing.md) |

## Pflege

- Jede Aussage steht auf einer Seite, andere Seiten verlinken darauf.
- Änderungen an Umfang, Schnittstelle, Datenbank oder Konfiguration kommen zusammen mit ihrer Doku in denselben Commit.
- Diagramme sind Mermaid-Text im Markdown. GitHub zeigt sie als Grafik, Änderungen sind im Diff lesbar.
- Die Bildschirmfotos unter `images/` zeigen die erfundenen Verträge aus `frontend/designer/sample.ts`. Keine Bilder echter Installationen einchecken.
- `hosting.md` liegt als `ANLEITUNG.md` im Bundle und wird dort als Text gelesen. Deshalb steht darin kein Diagramm und kein Verweis auf andere Seiten.
