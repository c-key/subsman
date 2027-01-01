# Fachregeln

Die Regeln stehen im Code unter `src/Domain`. Dort sind sie maßgeblich, `tests/` prüft sie. Berechnete Termine sind eine Planungshilfe und keine Rechtsberatung, es gilt der Vertrag.

## Begriffe

| Begriff | Im Code | Bedeutung |
| --- | --- | --- |
| Vertrag | `Contract` | Stammdaten, Konditionen und Pausenstatus, wird immer als Ganzes gespeichert |
| Konditionen | `Terms` | Anbieter, Tarif, Beschreibung und Preis ab einem Tag |
| Zeitraum | `TermsPeriod` | Konditionen mit errechnetem Ende und geltendem Turnus |
| Turnus | `Cycle` | Abstand wie „alle 3 Monate“ |
| Zahlungsplan | `Billing` | erster Zahlungstag und Turnus, ohne Turnus einmalig |
| Fälligkeit | `DuePayment` | errechneter Zahlungstag mit Preis und bezahltem Zeitraum |
| Zahlung | `Payment` | was an einer Fälligkeit geschah: bezahlt oder ausgefallen |
| Verlängerung | `Renewal` | erster Tag der neuen Laufzeit, Dauer, Kündigungsfrist |
| Eintrag | `Label` | Anbieter, Kategorie, Zahlungsart, Profil oder Tag |
| Vorlage | `Template` | Werte für neue Verträge, selbst kein Vertrag |
| Kündigung | `Cancellation` | Tag, an dem gekündigt wurde, und Tag der Bestätigung |
| Bestand | | alle Verträge eines Kontos, wird als Ganzes freigegeben |
| Revision | `revision` | Zähler gegen gleichzeitige Änderungen |

```mermaid
classDiagram
    Contract "1" *-- "1..*" Terms : Konditionen
    Contract *-- ContractDetails
    Contract *-- "0..1" Cancellation : Kündigung
    ContractDetails *-- "0..1" Billing : Zahlungsplan
    ContractDetails *-- Renewal
    ContractDetails *-- Labels
    Terms *-- Money
    Terms *-- "0..1" Billing : neuer Zahlungsplan
    Billing *-- "0..1" Cycle
    Renewal *-- "0..2" Cycle : Dauer und Frist
    Payment --> Contract : contractId und due
    Payment *-- Money
```

## Status

```mermaid
stateDiagram-v2
    state "beginnt später" as upcoming
    state "aktiv" as active
    state "pausiert" as suspended
    state "beendet" as ended
    [*] --> upcoming : Beginn in der Zukunft
    [*] --> active : Beginn heute oder früher
    upcoming --> active : Beginn erreicht
    upcoming --> suspended : pausieren
    active --> suspended : pausieren
    suspended --> active : fortsetzen
    suspended --> upcoming : fortsetzen vor Beginn
    active --> ended : Vertragsende verstrichen
    suspended --> ended : Vertragsende verstrichen
```

Der Status ist nicht gespeichert, er ergibt sich aus Beginn, Ende und Pause. Am letzten Vertragstag gilt der Vertrag noch.

## Termine

- Es zählen Kalendertage in der Zeitzone aus `config.local.php`. Wochenenden und Feiertage verschieben nichts.
- Ein Turnus zählt immer ab dem ersten Termin, nicht ab dem letzten. Aus dem 31.01. werden 28.02., 31.03. und 30.04.
- Erlaubt sind 1 bis 366 Tage, 104 Wochen, 120 Monate oder 10 Jahre.
- Eine Zahlung deckt den Zeitraum bis zum Tag vor der nächsten. Einmalige Zahlungen haben keinen Zeitraum.

## Konditionen

```mermaid
gantt
    title Ein Vertrag mit zwei Preiswechseln, heute ist der 15.06.2026
    dateFormat YYYY-MM-DD
    axisFormat %m.%Y
    todayMarker off
    section Preis
    12,99 €                 :done, a, 2024-02-03, 2025-11-03
    14,99 € (aktuell)       :active, b, 2025-11-03, 2026-09-03
    16,99 € (geplant)       :c, 2026-09-03, 2027-02-03
    section Termine
    Heute :milestone, crit, t, 2026-06-15, 0d
    Entscheidung bis 20.08. :milestone, d, 2026-08-20, 0d
```

- Die ersten Konditionen beginnen am Vertragsbeginn. Je Tag gibt es höchstens eine Zeile.
- Das Ende eines Zeitraums ist nicht gespeichert. Es ist der Tag vor den nächsten Konditionen oder das Vertragsende. Zieht man eine Änderung zurück, gilt der vorige Preis weiter.
- Wirksame Konditionen lassen sich berichtigen, aber nicht zurückziehen. Zurückziehen geht bis zum Tag vor der Wirksamkeit.
- Eine Änderung kann einen neuen Zahlungsplan mitbringen. Ohne eigenen Plan gilt der vorige weiter.
- Entscheidungsfrist und Wirksamkeit sind zwei Termine. Die Frist liegt spätestens am Tag der Wirksamkeit.
- Der Anbieter gehört zu den Konditionen, damit ein Wechsel im Verlauf sichtbar bleibt.

## Verlängerung und Kündigungsfrist

Das Verlängerungsdatum ist der erste Tag der neuen Laufzeit. Der letzte Kündigungstag ist das Verlängerungsdatum minus Kündigungsfrist minus ein Tag.

> Verlängerung am 01.03.2027, Frist 1 Monat: 01.02.2027 minus ein Tag, also kündigen bis 31.01.2027.

```mermaid
flowchart TD
    start{Eingetragener<br>Kündigungstag<br>heute oder später?}
    start -->|ja| entered[Eingetragener Tag gilt]
    start -->|nein| notice{Kündigungsfrist<br>eingetragen?}
    notice -->|nein| none[Kein Kündigungstag]
    notice -->|ja| calc[Frist für die nächste Verlängerung berechnen]
    calc --> past{Tag heute<br>oder später?}
    past -->|ja| ends{Spätestens am<br>Vertragsende?}
    past -->|nein| more{Weitere<br>Verlängerung?}
    more -->|ja| calc
    more -->|nein| none
    ends -->|ja| result[Berechneter Tag gilt]
    ends -->|nein| none
```

- Ein eingetragener Kündigungstag ersetzt die Berechnung für die eingetragene Verlängerung. Danach rechnet SubsMan wieder.
- Ein Kündigungstag oder eine Verlängerung nach dem Vertragsende entfällt, auch ein eingetragener. Der letzte Vertragstag selbst zählt noch.
- Ohne Verlängerungsdauer gibt es nur die eine eingetragene Verlängerung.

## Kündigung

SubsMan hält fest, wann du gekündigt hast und wann der Anbieter bestätigt hat. Es verschickt selbst nichts.

```mermaid
stateDiagram-v2
    state "nicht gekündigt" as none
    state "gekündigt" as sent
    state "Kündigung bestätigt" as confirmed
    [*] --> none
    none --> sent : Tag der Kündigung eintragen
    sent --> confirmed : Bestätigung und Vertragsende eintragen
    none --> confirmed : beides zusammen eintragen
    sent --> none : Eintrag entfernen
    confirmed --> none : Eintrag entfernen, Vertragsende bleibt
```

- Ab dem Tag der Kündigung gibt es keinen Kündigungstag mehr. Zahlungen und Verlängerungen laufen weiter, bis der Anbieter bestätigt.
- Mit der Bestätigung endet der Vertrag am bestätigten Tag. Zahlungen und Verlängerungen danach entfallen.
- Geplante Konditionen nach dem bestätigten Ende muss man vorher zurückziehen.
- Die Bestätigung kann nicht vor der Kündigung liegen. Beide Tage liegen nicht in der Zukunft.
- Das vorgeschlagene Vertragsende ist der Tag vor der ersten Verlängerung, deren Frist am Tag der Kündigung noch nicht verstrichen war. Ohne Kündigungsfrist gibt es keinen Vorschlag.
- Das Kündigungsschreiben nennt dieses Datum und hilfsweise den nächstmöglichen Zeitpunkt. Alle Texte lassen sich vor dem Drucken ändern. SubsMan speichert davon nur den Absender.

### Kündigungsschreiben je Vertragsart

SubsMan erkennt die Vertragsart an Wörtern im Namen, sonst in der Kategorie. Sie lässt sich im Formular ändern und wird nicht gespeichert. Ohne Treffer gilt „Allgemein“.

| Vertragsart | Nummern im Schreiben | Steht schon im Text | Sätze zum Ergänzen |
|---|---|---|---|
| Allgemein | Kunden- oder Vertragsnummer | | Preiserhöhung |
| Mobilfunk | dazu Rufnummer | | Rufnummer mitnehmen, stillschweigend verlängert, Preiserhöhung, Umzug ohne Versorgung |
| Internet und Festnetz | dazu Rufnummer | | wie Mobilfunk, dazu Leihgeräte |
| Strom, Gas | dazu Zählernummer | Schlussrechnung | Zählerstand, Preiserhöhung, Umzug |
| Kfz-Versicherung | Versicherungsnummer, Kennzeichen | | Schadenfreiheitsklasse, Beitragserhöhung, Schadensfall |
| Andere Versicherung | Versicherungsnummer | | Beitragserhöhung, Schadensfall |
| Fitnessstudio und Verein | Mitgliedsnummer | | Krankheit, Beitragserhöhung |
| Zeitung und Zeitschrift | Kunden- oder Abonummer | | Preiserhöhung |
| Streaming und Pay-TV | Kunden- oder Vertragsnummer | | Leihgeräte, Preiserhöhung |

- Bei jeder Art gibt es zusätzlich: Lastschrift widerrufen, keine Werbung, Daten löschen, Todesfall.
- Wer die Art wechselt, behält selbst geschriebenen Text. Ausgetauscht werden nur der erste Satz und Sätze, die es bei der neuen Art nicht gibt.
- Sätze zur Sonderkündigung nennen den Termin der ordentlichen Kündigung als Ersatz. SubsMan prüft nicht, ob ein Recht auf Sonderkündigung besteht.

## Zahlungen

```mermaid
flowchart TD
    due[Fälligkeit bis heute] --> recorded{Erfasst?}
    recorded -->|bezahlt| paid[Bezahlt]
    recorded -->|ausgefallen| skipped[Ausgefallen]
    recorded -->|nein| tracked{Vor Beginn<br>der Erfassung?}
    tracked -->|ja| ignored[Wird nicht angemahnt]
    tracked -->|nein| mode{Zahlungen<br>automatisch?}
    mode -->|ja| assumed[Als bezahlt angenommen]
    mode -->|nein| open[Offen]
```

- Angenommene Zahlungen sind berechnet, nicht gespeichert. Ändert man Turnus oder Erfassungsart, schreibt SubsMan sie vorher fest. Die Vergangenheit bleibt also gleich.
- Eine erfasste Zahlung behält ihren Betrag, auch wenn die Konditionen später berichtigt werden.
- Zahlungen in der Zukunft lassen sich nicht erfassen.
- Beim Pausieren entfallen Zahlungen ab diesem Tag. Beim Fortsetzen trägt SubsMan die Fälligkeiten vom Beginn der Pause bis gestern als ausgefallen ein. Fristen und Verlängerungen laufen während der Pause weiter.

## Kosten

- Beträge sind ganze Zahlen in der kleinsten Einheit, nie Gleitkommazahlen. Umgerechnet wird nur für Summen, siehe [Währungen](#währungen).
- Jahreskosten = Preis × Fälligkeiten pro Jahr. Ein Jahr zählt 365 Tage, 12 Monate oder 365/7 Wochen. Monatswerte sind ein Zwölftel davon.

| Turnus | Preis | Rechnung | Jahr | Monat |
| --- | --- | --- | --- | --- |
| monatlich | 14,99 € | × 12 | 179,88 € | 14,99 € |
| alle 3 Monate | 29,97 € | × 4 | 119,88 € | 9,99 € |
| wöchentlich | 5,00 € | × 365/7 | 260,71 € | 21,73 € |

- Laufende Kosten zählen nur aktive Verträge mit Turnus zum heutigen Preis. Einmalige Zahlungen und pausierte Verträge zählen nicht.
- „Zahlungen je Monat“ nimmt den erfassten Betrag, sonst den Preis am Fälligkeitstag. Ausgefallene Zahlungen zählen nicht, einmalige schon.
- Ein Budget gilt pro Monat und Währung, für alle Verträge oder eine Kategorie. Verglichen wird mit den laufenden Kosten, nicht mit den Zahlungen des Monats. Eine Jahreszahlung zählt deshalb mit einem Zwölftel.

## Währungen

Ohne gewählte Währung summiert SubsMan jede für sich. Mit gewählter Währung rechnet es Summen, Auswertung und Budgets um. Der Preis am Vertrag bleibt in seiner Währung.

- Ein Kurs ist der Preis eines Euros. Betrag in der Zielwährung = Betrag ÷ Kurs der Vertragswährung × Kurs der Zielwährung, je Betrag auf die kleinste Einheit gerundet.
- Laufende Kosten und Budgets nehmen den neuesten Kurs.
- „Zahlungen je Monat“ nimmt für jede Zahlung den Kurs am Tag ihrer Fälligkeit.
- Der Kostenverlauf nimmt in jedem Monat den Kurs an dem Tag, auf den die erste Zahlung des Vertrags fiel. Bei einer ersten Zahlung am 10. ist das der 10. jedes Monats. Bringt eine Änderung einen neuen Zahlungsplan mit, gilt ab dann dessen Tag.
- An Wochenenden und Feiertagen gilt der letzte Kurs davor. Für kommende Tage und Tage ohne ältere Kurse gilt der neueste.
- Fehlt eine Währung in den neuesten Kursen, bleibt sie eine eigene Summe. Das gilt z. B. für den Rubel, für den die EZB seit 2022 keinen Kurs veröffentlicht.
- Ein Budget behält seine Währung. Ist eine Zielwährung gewählt, zählen auch Verträge in anderen Währungen mit, umgerechnet in die Währung des Budgets.

## Erinnerungen

SubsMan erinnert an diese Termine, sobald ein Vorlauf des Vertrags erreicht ist:

| Art | Termin |
| --- | --- |
| Zahlung | nächste Fälligkeit |
| Kündigungsfrist | letzter Kündigungstag |
| Verlängerung | erster Tag der neuen Laufzeit |
| Tarifänderung | Wirksamkeit geplanter Konditionen |
| Entscheidungsfrist | eingetragene Frist geplanter Konditionen |

Ein Vertrag hat ein bis fünf Vorläufe von 0 bis 365 Tagen, voreingestellt ist einer mit 14 Tagen. Je Vertrag lassen sich Erinnerungen abschalten.

- Erinnerungen kommen per E-Mail. Wer möchte, wählt unter „Meine Daten“ stattdessen [ntfy](https://ntfy.sh) oder einen Webhook. SubsMan speichert die Adresse erst, wenn sie eine Testnachricht angenommen hat. Scheitert später der Versand, kommt die Erinnerung per E-Mail mit einem Hinweis darauf.
- Zu jedem Termin kommt je Vorlauf höchstens eine Erinnerung, auch wenn eine zurückgezogene Änderung mit gleichem Termin wieder angelegt wird.
- Sind beim Lauf mehrere Vorläufe erreicht, kommt nur die Erinnerung für den kürzesten. Danach folgen nur noch kürzere Vorläufe. Wer nach der Erinnerung von 14 auf 30 Tage ändert, bekommt also keine zweite.
- Verstrichene Termine holt SubsMan nicht nach.
- Wer freigegebene Verträge sieht, kann unter „Meine Daten“ Erinnerungen an deren Termine einschalten, je Eigentümer und unabhängig von der Rolle. Es gelten die Vorläufe und der Schalter am Vertrag. Die Nachricht nennt den Eigentümer.
- „Meine Daten“ zeigt, wann SubsMan zuletzt geprüft hat, und warnt nach zwei Tagen ohne Lauf. Admins sehen dazu, wie viele Erinnerungen der Lauf verschickt hat und bei wie vielen Konten er scheiterte.

## Einträge

Anbieter, Kategorie, Zahlungsart und Profil sind Texte am Vertrag oder an den Konditionen. Tags kann ein Vertrag mehrere haben, sie dienen nur zum Suchen und Filtern. Beim Speichern merkt sich SubsMan neue Namen als Eintrag.

- Umbenennen ändert alle Verträge, Zeiträume und Vorlagen. Gibt es den Zielnamen schon, führt SubsMan beide zusammen. Haben beide ein Icon, Logo, Aussehen oder Budget, behält das Ziel sein eigenes.
- Löschen leert das Feld in allen Verträgen, Zeiträumen und Vorlagen und entfernt Icon, Logo, Aussehen und Budget des Eintrags.
- Beides erhöht die Revision der betroffenen Verträge. Ein noch offenes Formular kann den alten Namen dann nicht zurückschreiben.

## Vorlagen

- Eine eigene Vorlage übernimmt alles vom Vertrag außer den Tagen, mit den heute geltenden Konditionen. Sie zählt nicht in Summen und hat keine Termine.
- Mitgeliefert sind übliche Verträge wie Mobilfunk, Strom und Versicherung mit Turnus, Laufzeit und Frist, ohne Preise. Die Werte sind in Deutschland üblich und nicht mit einzelnen Anbietern abgeglichen.
- Die erste Verlängerung liegt eine Laufzeit nach dem Beginn. Sie wandert mit dem Beginn mit, bis man sie selbst ändert.

## Grenzwerte

| Feld | Grenze |
| --- | --- |
| Vertragsname | 1 bis 180 Zeichen |
| Anbieter, Kategorie, Profil, Zahlungsart | 80 Zeichen |
| Tags | 20 je Vertrag, je 80 Zeichen |
| Tarif | 160 Zeichen |
| Beschreibung, Notiz am Vertrag | je 4.000 Zeichen |
| Notiz an einer Zahlung, Absender für Schreiben | je 500 Zeichen |
| Link | `http` oder `https`, 2.000 Bytes |
| Betrag | 0 bis 999.999.999.999 in der kleinsten Einheit, bei Budgets mindestens 1 |
| Währung | drei Großbuchstaben |
| Datum | 01.01.1970 bis 31.12.2199 |
| Profilbild, Logo | PNG, JPEG oder WebP, 256 × 256 Pixel, 24.000 Zeichen als Data-URL |
