import {writable, derived} from 'svelte/store';
import type {Cycle, Unit} from './api/types';
import {fill} from './fill';

export type Locale = 'de' | 'en';
const de = {
  language: 'Sprache', theme: 'Darstellung', loading: 'Lädt …', login: 'Anmelden', loginName: 'Benutzername oder E-Mail', menu: 'Menü', signedInAs: 'Angemeldet als',
  myData: 'Meine Daten', signIn: 'Anmeldung und Erinnerungen', changePassword: 'Passwort ändern', repeatPassword: 'Neues Passwort wiederholen', accountSaved: 'Deine Daten sind gespeichert.',
  addReminder: 'Weitere Erinnerung', reminders: 'Erinnerungen', contractsOfName: 'Verträge von {name}',
  sharedRemindersHint: 'Zu diesen freigegebenen Verträgen bekommst du Erinnerungen, wenn du es einschaltest. Wann sie kommen, legt der Eigentümer am Vertrag fest.',
  channel: 'Erinnerungen kommen', channels: {'': 'per E-Mail', ntfy: 'über ntfy', webhook: 'über einen Webhook'},
  channelHints: {ntfy: 'Adresse des Themas, z. B. https://ntfy.sh/mein-thema. Wer den Namen des Themas kennt, kann mitlesen. Nimm einen, den niemand errät.', webhook: 'SubsMan schickt ein POST mit JSON, darin title und message.'},
  channelPrivacy: 'Der Empfänger erfährt Namen und Termine der Verträge. Beim Speichern geht eine Testnachricht raus. Scheitert später der Versand, kommt die Erinnerung per E-Mail.', channelSaved: 'Gespeichert.',
  lastRun: 'Zuletzt geprüft: {moment}.', runNumbers: 'Erinnerungen verschickt: {sent}. Konten mit Fehlern: {failed}.',
  runOverdue: 'Das ist mehr als zwei Tage her. Bis der Cronjob wieder läuft, kommen keine Erinnerungen.',
  noRun: 'SubsMan hat noch nie geprüft, ob Erinnerungen fällig sind. Dafür muss der Cronjob eingerichtet sein.',
  usernameHint: '2 bis 40 Zeichen: Buchstaben ohne Umlaute, Ziffern, Punkt, Binde- und Unterstrich. Leer lassen, um nur die E-Mail zu nutzen.',
  emailHint: 'An diese Adresse gehen auch die Erinnerungen, wenn du keinen anderen Weg wählst.', passwordHint: 'Mindestens 12 Zeichen. Andere Geräte werden abgemeldet.',
  currentPasswordHint: 'Zur Bestätigung einer neuen E-Mail oder eines neuen Passworts.', knownValues: 'Bisherige Einträge: {field}',
  labels: 'Einträge verwalten', labelsHint: 'Ein neuer Name gilt in allen Verträgen, auch in früheren Zeiträumen und in Vorlagen. Gibt es ihn schon, werden beide Einträge zusammengeführt.',
  labelKinds: {provider: 'Anbieter', paymentMethod: 'Zahlungsarten', category: 'Kategorien', profile: 'Profile', tag: 'Tags'}, noLabels: 'Noch keine Einträge.',
  confirmMerge: '„{to}“ gibt es schon. „{from}“ damit zusammenführen? Das lässt sich nicht rückgängig machen.', add: 'Hinzufügen', unused: 'nicht verwendet', oneContract: '1 Vertrag',
  confirmDelete: '„{name}“ löschen?', confirmDeleteUsed: '„{name}“ ist eingetragen in: {uses}. Trotzdem löschen? Das Feld ist dort danach leer, auch in früheren Zeiträumen. Das lässt sich nicht rückgängig machen.',
  lowercaseHint: 'Beginnt mit einem Kleinbuchstaben. Ist das so gewollt?',
  design: 'Design', designHint: 'Farben und Icons für dein Konto, unabhängig von Hell und Dunkel.',
  layout: 'Ansicht der Liste', layouts: {cards: 'Kacheln', table: 'Tabelle'},
  priceTimeline: 'Preisverlauf', startPrice: 'Startpreis', samePrice: {same: 'Preis unverändert', other: 'Neuer Preis'}, today: 'Heute', preview: 'Vorschau', removeImage: 'Bild entfernen', icon: 'Icon', noIcon: 'Kein Icon', searchIcons: 'Icon suchen', noIconFound: 'Kein Icon passt zur Suche.', iconsUnavailable: 'Die Icons konnten nicht geladen werden. Bitte die Seite neu laden.', password: 'Passwort', logout: 'Abmelden',
  views: 'Ansichten', contracts: 'Verträge', agenda: 'Termine', statistics: 'Auswertung', create: 'Neuer Vertrag', edit: 'Bearbeiten',
  editTitle: 'Vertrag bearbeiten', exportDb: 'SQLite exportieren', save: 'Speichern', cancel: 'Abbrechen', back: 'Zurück zur Übersicht', reload: 'Neu laden',
  addTag: 'Tag hinzufügen', removeTag: 'Tag entfernen: {name}', logo: 'Logo',
  template: 'Vorlage', noTemplate: 'Ohne Vorlage', templateGroups: {own: 'Eigene', common: 'Übliche Verträge'}, commonHint: 'Übliche Werte aus Deutschland. Bitte mit deinem Vertrag vergleichen.',
  templates: 'Vorlagen', noTemplates: 'Noch keine Vorlagen.', templatesHint: 'Eine eigene Vorlage entsteht in der Ansicht eines Vertrags über „Als Vorlage speichern“.',
  saveTemplate: 'Als Vorlage speichern', templateSaved: 'Die Vorlage ist gespeichert.', confirmTemplate: 'Vorlage „{name}“ ersetzen?',
  clone: 'Klonen', copySuffix: '(Kopie)', suspend: 'Pausieren', resume: 'Fortsetzen', remove: 'Löschen',
  confirmRemove: '„{name}“ mit allen Konditionen und Zahlungen endgültig löschen?', confirmWithdraw: 'Geplante Änderung ab {date} zurückziehen?',
  confirmDiscard: 'Eingaben verwerfen?', confirmLeave: 'Nicht gespeicherte Eingaben unter {names}. Seite verlassen und Eingaben verwerfen?', unsaved: 'nicht gespeichert', confirmReopen: 'Zahlung vom {date} wieder als offen führen?',
  basics: 'Vertrag', terms: 'Konditionen', billing: 'Zahlung', renewalAndNotice: 'Verlängerung und Kündigung', reminder: 'Erinnerung', assignment: 'Einordnung',
  fields: {
    username: 'Benutzername', email: 'E-Mail', newPassword: 'Neues Passwort', currentPassword: 'Aktuelles Passwort',
    name: 'Name', start: 'Beginn', ends: 'Vertragsende', provider: 'Anbieter', tier: 'Tarif', description: 'Leistung', minor: 'Betrag', currency: 'Währung',
    payment: 'Erster Zahlungstermin', paymentEvery: 'Zahlungsturnus', paymentMethod: 'Zahlungsart', tracking: 'Zahlungen erfassen', trackedFrom: 'Zahlungen erfassen ab',
    renewal: 'Nächste Verlängerung am', renewalEvery: 'Verlängert sich jeweils um', notice: 'Kündigungsfrist', cancelBy: 'Kündigen bis (abweichend)',
    tag: 'Tags', tags: 'Tags', leadDays: 'Tage vorher', reminders: 'Erinnern', channel: 'Adresse für Erinnerungen', category: 'Kategorie', profile: 'Profil', color: 'Farbe', image: 'Bild', notes: 'Notiz', link: 'Link',
    sentOn: 'Gekündigt am', confirmedOn: 'Bestätigt am', recipient: 'Anschrift des Anbieters', sender: 'Dein Name und deine Anschrift', subject: 'Betreff', letterText: 'Text',
    from: 'Gilt ab', decision: 'Entscheidung bis', billingFrom: 'Neuer erster Zahlungstermin', billingEvery: 'Neuer Zahlungsturnus',
    due: 'Fällig am', status: 'Status', paidOn: 'Bezahlt am', coveredUntil: 'Bezahlt bis', note: 'Notiz', role: 'Rolle', days: 'Gültig', login: 'Benutzername oder E-Mail', password: 'Passwort',
  } as Record<string, string>,
  tracking: {manual: 'Selbst bestätigen', auto: 'Automatisch als bezahlt führen'},
  priceHint: 'Preis, Tarif und Anbieter werden in den Konditionen des Vertrags geändert, damit der Verlauf erhalten bleibt.',
  renewalHint: 'Aus Verlängerung und Kündigungsfrist wird der letzte Kündigungstag berechnet. Ein abweichendes Datum gilt nur für die nächste Verlängerung. Maßgeblich ist dein Vertrag, die Berechnung ist keine Rechtsberatung.',
  billingChange: 'Abbuchungstag oder Zahlungsturnus ändern', none: 'keine', once: 'einmalig', count: 'Anzahl', unit: 'Einheit',
  nextPayment: 'Nächste Zahlung', nextDeadline: 'Kündigen bis', nextRenewal: 'Verlängert sich am',
  period: 'Zeitraum', price: 'Preis', every: 'Turnus', actions: 'Aktionen', now: 'aktuell', planned: 'geplant', since: 'seit {date}', fromDate: 'ab {date}',
  change: 'Änderung erfassen', changeTitle: 'Anbieter-, Tarif- oder Preisänderung', correct: 'Korrigieren', correction: 'Konditionen korrigieren', withdraw: 'Zurückziehen',
  cancellation: 'Kündigung', cancellations: {sent: 'gekündigt', confirmed: 'Kündigung bestätigt'}, recordCancellation: 'Kündigung eintragen', editCancellation: 'Kündigung bearbeiten',
  cancellationHint: 'SubsMan verschickt nichts an den Anbieter. Trage hier ein, was du verschickt hast und was bestätigt wurde. Mit der Bestätigung endet der Vertrag am bestätigten Tag.',
  withdrawCancellation: 'Eintrag entfernen', confirmWithdrawCancellation: 'Den Eintrag zur Kündigung entfernen? Ein eingetragenes Vertragsende bleibt stehen, du änderst es unter „Bearbeiten“.', notConfirmed: 'noch nicht bestätigt', confirmedEnd: 'Bestätigtes Vertragsende',
  letter: 'Kündigungsschreiben', letterHint: 'Prüfe Datum und Frist vor dem Abschicken. Dein Absender wird für weitere Schreiben gespeichert, die anderen Angaben nicht.', print: 'Drucken oder als PDF speichern',
  letterSubject: 'Kündigung: {name}', letterArea: 'Art des Vertrags', letterAdd: 'Sätze ergänzen', letterAddHint: 'Ein zweiter Klick entfernt den Satz wieder. SubsMan prüft nicht, ob du ein Recht auf eine Sonderkündigung hast.', letterNextDate: 'zum nächstmöglichen Zeitpunkt', letterDate: 'zum {date}, hilfsweise zum nächstmöglichen Zeitpunkt',
  letterGreeting: 'Sehr geehrte Damen und Herren,', letterOpening: 'hiermit kündige ich {what} „{name}“ {when}.',
  letterConfirm: 'Bitte bestätigen Sie mir die Kündigung und den Tag, an dem der Vertrag endet, schriftlich.', letterClosing: 'Mit freundlichen Grüßen',
  /* `detail` is a second number some providers ask for, empty if there is none. */
  letterAreas: {
    general: {label: 'Allgemein', what: 'den Vertrag', reference: 'Kunden- oder Vertragsnummer', detail: ''},
    mobile: {label: 'Mobilfunk', what: 'den Mobilfunkvertrag', reference: 'Kunden- oder Vertragsnummer', detail: 'Rufnummer'},
    internet: {label: 'Internet und Festnetz', what: 'den Internet- und Telefonvertrag', reference: 'Kunden- oder Vertragsnummer', detail: 'Rufnummer'},
    electricity: {label: 'Strom', what: 'den Stromliefervertrag', reference: 'Kunden- oder Vertragsnummer', detail: 'Zählernummer'},
    gas: {label: 'Gas', what: 'den Gasliefervertrag', reference: 'Kunden- oder Vertragsnummer', detail: 'Zählernummer'},
    car: {label: 'Kfz-Versicherung', what: 'die Kfz-Versicherung', reference: 'Versicherungsnummer', detail: 'Kennzeichen'},
    insurance: {label: 'Andere Versicherung', what: 'den Versicherungsvertrag', reference: 'Versicherungsnummer', detail: ''},
    membership: {label: 'Fitnessstudio und Verein', what: 'die Mitgliedschaft', reference: 'Mitgliedsnummer', detail: ''},
    press: {label: 'Zeitung und Zeitschrift', what: 'das Abonnement', reference: 'Kunden- oder Abonummer', detail: ''},
    media: {label: 'Streaming und Pay-TV', what: 'das Abonnement', reference: 'Kunden- oder Vertragsnummer', detail: ''},
  },
  letterSentences: {
    debit: {label: 'Lastschrift widerrufen', text: 'Ein erteiltes SEPA-Lastschriftmandat widerrufe ich zum Ende des Vertrags.'},
    noContact: {label: 'Keine Werbung', text: 'Bitte rufen Sie mich nicht an und schicken Sie mir keine Angebote, um mich als Kunden zurückzugewinnen.'},
    erase: {label: 'Daten löschen', text: 'Bitte löschen Sie meine personenbezogenen Daten nach dem Ende des Vertrags, soweit Sie sie nicht aufbewahren müssen.'},
    death: {label: 'Todesfall', text: 'Die Person, auf die der Vertrag läuft, ist verstorben. Ich kündige deshalb außerordentlich, hilfsweise zum oben genannten Zeitpunkt. Eine Kopie der Sterbeurkunde liegt bei.'},
    price: {label: 'Preiserhöhung', text: 'Sie haben eine Preiserhöhung angekündigt. Ich kündige deshalb außerordentlich zu dem Tag, an dem sie wirksam wird, hilfsweise zum oben genannten Zeitpunkt.'},
    premium: {label: 'Beitragserhöhung', text: 'Sie haben eine Beitragserhöhung angekündigt. Ich kündige deshalb außerordentlich zu dem Tag, an dem sie wirksam wird, hilfsweise zum oben genannten Zeitpunkt.'},
    number: {label: 'Rufnummer mitnehmen', text: 'Ich möchte meine Rufnummer zu einem anderen Anbieter mitnehmen. Bitte geben Sie sie dafür frei.'},
    extended: {label: 'Stillschweigend verlängert', text: 'Falls sich der Vertrag bereits stillschweigend verlängert hat, kündige ich ihn mit einer Frist von einem Monat.'},
    unavailable: {label: 'Umzug ohne Versorgung', text: 'Ich ziehe um. Falls Sie die vereinbarte Leistung an meiner neuen Anschrift nicht anbieten, kündige ich außerordentlich mit einer Frist von einem Monat.'},
    hardware: {label: 'Leihgeräte zurückgeben', text: 'Bitte teilen Sie mir mit, welche Leihgeräte ich bis wann an welche Anschrift zurückschicken soll.'},
    finalBill: {label: 'Schlussrechnung', text: 'Bitte schicken Sie mir eine Schlussrechnung und zahlen Sie mir ein Guthaben aus.'},
    meter: {label: 'Zählerstand', text: 'Den Zählerstand teile ich Ihnen zum Ende der Lieferung mit.'},
    moving: {label: 'Umzug', text: 'Ich ziehe um. Ich kündige deshalb außerordentlich zum Tag meines Auszugs, frühestens mit einer Frist von sechs Wochen, hilfsweise zum oben genannten Zeitpunkt.'},
    noClaims: {label: 'Schadenfreiheitsklasse', text: 'Bitte bestätigen Sie meinem neuen Versicherer auf dessen Anfrage die Schadenfreiheitsklasse.'},
    claim: {label: 'Schadensfall', text: 'Nach dem zuletzt von Ihnen bearbeiteten Schadensfall kündige ich außerordentlich mit sofortiger Wirkung, hilfsweise zum oben genannten Zeitpunkt.'},
    health: {label: 'Krankheit', text: 'Ich kann das Angebot aus gesundheitlichen Gründen dauerhaft nicht mehr nutzen. Ich kündige deshalb außerordentlich, hilfsweise zum oben genannten Zeitpunkt. Ein ärztliches Attest liegt bei.'},
  },
  open: 'Offene Zahlungen', history: 'Zahlungshistorie', noHistory: 'Noch keine Zahlungen erfasst.', openState: 'Offen', paid: 'Bezahlt', skipped: 'Ausgefallen',
  markPaid: 'Als bezahlt markieren', markSkipped: 'Als ausgefallen markieren', recordTitle: 'Zahlung vom {date}', adjust: 'Anpassen', reopen: 'Wieder öffnen', automatic: 'automatisch',
  states: {active: 'aktiv', upcoming: 'beginnt später', suspended: 'pausiert', ended: 'beendet'},
  search: 'Suchen', filter: 'Filtern', all: 'Alle', unassigned: 'Ohne Angabe', sortBy: 'Sortieren nach', reverse: 'Reihenfolge umkehren', resetFilters: 'Alle Filter entfernen', activeFilters: 'Aktive Filter', removeFilter: 'Filter entfernen: {name}', filterHint: 'Mehrere Werte eines Felds gelten als „oder“, verschiedene Felder als „und“.',
  stateFilters: {current: 'Laufend', open: 'Offene Zahlungen', cancelled: 'Gekündigt', suspended: 'Pausiert', upcoming: 'Beginnt später', ended: 'Beendet', all: 'Alle'},
  sortings: {name: 'Name', nextPayment: 'Nächster Zahlungstermin', nextDeadline: 'Kündigungsfrist', price: 'Preis pro Jahr', category: 'Kategorie', profile: 'Profil', paymentMethod: 'Zahlungsart', provider: 'Anbieter'},
  groupBy: 'Gruppieren nach', empty: 'Noch keine Verträge.', noMatch: 'Kein Vertrag passt zu diesen Filtern.', noPrice: 'Kein aktueller Preis',
  perMonth: 'pro Monat', perYear: 'pro Jahr', openCount: '{count} offen', shown: '{count} Verträge',
  overdue: 'Offene Zahlungen', next30: 'In den nächsten 30 Tagen', next90: 'In den nächsten 90 Tagen', later: 'Später', emptyAgenda: 'Keine anstehenden Termine.',
  agendaLayout: 'Ansicht der Termine', agendaLayouts: {list: 'Liste', calendar: 'Monatskalender'}, previousMonth: 'Vorheriger Monat', nextMonth: 'Nächster Monat', wholeMonth: 'Im ganzen Monat', noEvents: 'Keine Termine.',
  statisticsHint: 'Der Zeitraum gilt für Zahlungen je Monat und laufende Kosten pro Monat. Summen, Anteile und Budgets: laufende Verträge mit heutigem Preis, ohne einmalige Zahlungen und pausierte Verträge. Zahlungen je Monat: erfasste Beträge, sonst der Preis am Fälligkeitstag, auch einmalige. Beim Umrechnen gilt für vergangene Monate der Kurs am Tag der Abbuchung, sonst der neueste.',
  totalsIn: 'Summen in', eachCurrency: 'je Währung', convertedHint: 'Umgerechnet mit den Referenzkursen der EZB vom {date}.',
  runningContracts: 'Laufende Verträge', perDay: 'Pro Tag', peakMonth: 'Teuerster Monat im Zeitraum', shares: 'Anteile', mostExpensive: 'Teuerste Verträge',
  paymentsByMonth: 'Zahlungen je Monat', chartPeriods: {next: 'Nächste 12 Monate', last: 'Letzte 12 Monate', month: 'Monat', quarter: 'Quartal', year: 'Jahr', custom: 'Eigener Zeitraum'}, range: {from: 'Von', to: 'Bis'}, month: 'Monat', year: 'Jahr', show: 'Anzeigen', earlier: 'Vorheriger Zeitraum', laterPeriod: 'Nächster Zeitraum',
  paymentsTotal: 'Summe im Zeitraum', pickMonth: 'Ein Klick auf einen Monat zeigt seine Verträge.', others: 'Weitere', total: 'Gesamt', sinceLastMonth: '{amount} zum Vormonat', fromTo: 'von {from} bis {to}.', values: 'Werte anzeigen',
  costTrend: 'Laufende Kosten pro Monat', costTrendHint: 'Alle Turnusse auf den Monat umgerechnet, Stand am Monatsende. Gestrichelt: geplante Entwicklung.', budgetLine: 'Rot: dein Gesamtbudget.',
  budgets: 'Budgets', budget: 'Budget', budgetFor: 'Gilt für', allContracts: 'Alle Verträge', budgetAmount: 'Betrag pro Monat', noBudgets: 'Noch kein Budget festgelegt.',
  budgetUsed: '{used} von {limit} pro Monat', budgetLeft: '{amount} frei', budgetOver: '{amount} über dem Budget', confirmBudget: 'Budget „{name}“ löschen?', confirmDeleteBudget: 'Das Budget der Kategorie wird mitgelöscht.',
  budgetHint: 'Verglichen werden die laufenden Kosten pro Monat. Eine Jahreszahlung zählt mit einem Zwölftel.',
  calendar: 'Kalender', calendarHint: 'Termine im Kalenderprogramm anzeigen, als Abo oder als einmaliger Download (iCal). Enthalten sind Vertragsnamen, Art und Datum, keine Beträge.',
  calendarCreate: 'Abo-Adresse erstellen', calendarRenew: 'Neue Abo-Adresse erstellen', calendarRevoke: 'Abo beenden', calendarDownload: 'iCal-Datei herunterladen', calendarAddress: 'Abo-Adresse',
  calendarSecret: 'Wer diese Adresse kennt, sieht deine Termine. Sie wird nur jetzt angezeigt.', calendarActive: 'Ein Abo ist aktiv. Eine neue Adresse macht die bisherige ungültig.',
  confirmCalendarRenew: 'Neue Adresse erstellen? Kalender mit der bisherigen Adresse werden nicht mehr aktualisiert.', confirmCalendarRevoke: 'Abo beenden? Kalender mit dieser Adresse werden nicht mehr aktualisiert.', copy: 'Kopieren', copied: 'Kopiert',
  emptyStatistics: 'Keine laufenden Kosten.', themes: {auto: 'System', light: 'Hell', dark: 'Dunkel'},
  events: {Zahlung: 'Zahlung', Kündigungsfrist: 'Kündigen bis', Verlängerung: 'Verlängerung', Tarifänderung: 'Neue Konditionen', Entscheidungsfrist: 'Entscheidung bis'} as Record<string, string>,
  roles: {viewer: 'Viewer', editor: 'Editor', admin: 'Admin'}, newPasswordHint: 'Mindestens 12 Zeichen.',
  roleHints: {viewer: 'sieht freigegebene Verträge und hat keine eigenen', editor: 'verwaltet eigene Verträge', admin: 'verwaltet eigene Verträge und die Konten'},
  role: 'Rolle', contractsOf: 'Verträge von', ownContracts: 'Meine Verträge', readOnly: 'Freigegeben, nur ansehen.', noShares: 'Noch hat dir niemand Verträge freigegeben. Bitte jemanden mit eigenen Verträgen, dich unter „Freigaben“ einzutragen: {name}',
  sharing: 'Freigaben', sharingHint: 'Diese Konten sehen alle deine Verträge mit Beträgen und Notizen. Ändern können sie nichts.', noViewers: 'Deine Verträge sind für niemanden freigegeben.',
  addViewer: 'Benutzername oder E-Mail des Kontos', share: 'Freigeben', endShare: 'Freigabe beenden', confirmEndShare: '{name} sieht deine Verträge dann nicht mehr. Freigabe beenden?',
  users: 'Konten', usersHint: 'Admins sehen keine Verträge anderer Konten. Eine Freigabe erteilt nur, wem die Verträge gehören.', you: 'dein Konto', blocked: 'gesperrt', block: 'Sperren', unblock: 'Entsperren',
  confirmBlock: '{name} sperren? Das Konto wird sofort abgemeldet, sein Kalender-Abo, seine Erinnerungen und seine Freigaben ruhen.',
  confirmRemoveUser: '{name} endgültig löschen? Alle Verträge, Zahlungen und Freigaben dieses Kontos gehen verloren. Soll nur der Zugang enden, genügt „Sperren“. Zum Löschen den Namen eingeben: {name}',
  confirmRole: {viewer: '{name} zum Viewer machen? Eigene Verträge bleiben gespeichert, sind aber erst wieder erreichbar, wenn das Konto Editor ist.', admin: '{name} zum Admin machen? Das Konto kann dann Rollen ändern, sperren und einladen.'} as Record<string, string>,
  sendReset: 'Passwort zurücksetzen', confirmReset: 'Einen Link für ein neues Passwort an {email} schicken? Er gilt einen Tag.', resetSent: 'Der Link ist unterwegs an {email}.',
  invitations: 'Offene Einladungen', noInvitations: 'Keine offenen Einladungen.', invite: 'Einladen', inviteName: 'Für wen', duration: 'Gültig', days: {1: '1 Tag', 7: '7 Tage', 30: '30 Tage'} as Record<number, string>,
  inviteShare: 'Darf meine Verträge sehen', seesYours: 'sieht die Verträge des einladenden Kontos', validUntil: 'gültig bis {date}', invitedBy: 'eingeladen von {name}', joinedOn: 'dabei seit {date}', confirmWithdrawInvite: 'Einladung für {name} zurückziehen? Der Link gilt dann nicht mehr.',
  inviteEmail: 'E-Mail (optional)', inviteEmailHint: 'Mit Adresse verschickt SubsMan den Link selbst. Ohne Adresse bekommst du ihn zum Kopieren.', inviteSent: 'Die Einladung ist unterwegs an {email}.',
  inviteLink: 'Einladungslink für {name}', inviteSecret: 'Schick den Link nur dieser Person. Er gilt einmal und wird nur jetzt angezeigt.',
  welcome: 'Willkommen, {name}', welcomeHint: 'Lege deine Anmeldung fest. Deine Rolle: {role}, {hint}.', resetTitle: 'Neues Passwort für {name}', createAccount: 'Konto anlegen',
  calendarHintShared: 'Die Termine dieser Verträge als iCal-Datei. Enthalten sind Vertragsnamen, Art und Datum, keine Beträge.',
};
const en: typeof de = {
  language: 'Language', theme: 'Appearance', loading: 'Loading …', login: 'Sign in', loginName: 'Username or email', menu: 'Menu', signedInAs: 'Signed in as',
  myData: 'My data', signIn: 'Sign-in and reminders', changePassword: 'Change password', repeatPassword: 'Repeat new password', accountSaved: 'Your data has been saved.',
  addReminder: 'Another reminder', reminders: 'Reminders', contractsOfName: 'Contracts of {name}',
  sharedRemindersHint: 'You get reminders about these shared contracts if you switch them on. The owner decides at the contract when they are sent.',
  channel: 'Reminders arrive', channels: {'': 'by email', ntfy: 'through ntfy', webhook: 'through a webhook'},
  channelHints: {ntfy: 'Address of the topic, such as https://ntfy.sh/my-topic. Anyone who knows the name of the topic can read along. Choose one that nobody can guess.', webhook: 'SubsMan sends a POST with JSON that contains title and message.'},
  channelPrivacy: 'The recipient learns the names and dates of the contracts. Saving sends a test message. If sending fails later, the reminder comes by email.', channelSaved: 'Saved.',
  lastRun: 'Last checked: {moment}.', runNumbers: 'Reminders sent: {sent}. Accounts with errors: {failed}.',
  runOverdue: 'That is more than two days ago. No reminders are sent until the cron job runs again.',
  noRun: 'SubsMan has never checked whether reminders are due. This needs the cron job to be set up.',
  usernameHint: '2 to 40 characters: a-z, digits, dot, hyphen and underscore. Leave empty to use the email address only.',
  emailHint: 'Reminders are sent to this address, too.', passwordHint: 'At least 12 characters. Other devices are signed out.',
  currentPasswordHint: 'Confirms a new email address or password.', knownValues: 'Previous entries: {field}',
  labels: 'Manage entries', labelsHint: 'A new name applies to all contracts, including earlier periods, and to templates. If it already exists, both entries are merged.',
  labelKinds: {provider: 'Providers', paymentMethod: 'Payment methods', category: 'Categories', profile: 'Profiles', tag: 'Tags'}, noLabels: 'No entries yet.',
  confirmMerge: '“{to}” already exists. Merge “{from}” into it? This cannot be undone.', add: 'Add', unused: 'not used', oneContract: '1 contract',
  confirmDelete: 'Delete “{name}”?', confirmDeleteUsed: '“{name}” is used in: {uses}. Delete it anyway? The field will be empty there, including earlier periods. This cannot be undone.',
  lowercaseHint: 'Starts with a lowercase letter. Is that intended?',
  design: 'Design', designHint: 'Colors and icons for your account, independent of light and dark.',
  layout: 'List layout', layouts: {cards: 'Cards', table: 'Table'},
  priceTimeline: 'Price history', startPrice: 'Initial price', samePrice: {same: 'Price unchanged', other: 'New price'}, today: 'Today', preview: 'Preview', removeImage: 'Remove picture', icon: 'Icon', noIcon: 'No icon', searchIcons: 'Search icons', noIconFound: 'No icon matches.', iconsUnavailable: 'The icons could not be loaded. Please reload the page.', password: 'Password', logout: 'Sign out',
  views: 'Views', contracts: 'Contracts', agenda: 'Schedule', statistics: 'Statistics', create: 'New contract', edit: 'Edit',
  editTitle: 'Edit contract', exportDb: 'Export SQLite', save: 'Save', cancel: 'Cancel', back: 'Back to overview', reload: 'Reload',
  addTag: 'Add tag', removeTag: 'Remove tag: {name}', logo: 'Logo',
  template: 'Template', noTemplate: 'No template', templateGroups: {own: 'Own', common: 'Typical contracts'}, commonHint: 'Typical values for Germany. Please compare them with your contract.',
  templates: 'Templates', noTemplates: 'No templates yet.', templatesHint: 'Open a contract and choose “Save as template” to create one.',
  saveTemplate: 'Save as template', templateSaved: 'The template has been saved.', confirmTemplate: 'Replace the template “{name}”?',
  clone: 'Clone', copySuffix: '(copy)', suspend: 'Pause', resume: 'Resume', remove: 'Delete',
  confirmRemove: 'Permanently delete “{name}” with all terms and payments?', confirmWithdraw: 'Withdraw the change scheduled for {date}?',
  confirmDiscard: 'Discard your input?', confirmLeave: 'Unsaved input under {names}. Leave the page and discard it?', unsaved: 'not saved', confirmReopen: 'Mark the payment of {date} as open again?',
  basics: 'Contract', terms: 'Terms', billing: 'Payment', renewalAndNotice: 'Renewal and cancellation', reminder: 'Reminder', assignment: 'Organisation',
  fields: {
    username: 'Username', email: 'Email', newPassword: 'New password', currentPassword: 'Current password',
    name: 'Name', start: 'Start date', ends: 'End date', provider: 'Provider', tier: 'Plan', description: 'Benefits', minor: 'Amount', currency: 'Currency',
    payment: 'First payment date', paymentEvery: 'Billing cycle', paymentMethod: 'Payment method', tracking: 'Payment tracking', trackedFrom: 'Track payments from',
    renewal: 'Next renewal on', renewalEvery: 'Renews for', notice: 'Notice period', cancelBy: 'Cancel by (override)',
    tag: 'Tags', tags: 'Tags', leadDays: 'Days in advance', reminders: 'Remind me', channel: 'Address for reminders', category: 'Category', profile: 'Profile', color: 'Colour', image: 'Picture', notes: 'Notes', link: 'Link',
    sentOn: 'Cancelled on', confirmedOn: 'Confirmed on', recipient: 'Address of the provider', sender: 'Your name and address', subject: 'Subject', letterText: 'Text',
    from: 'Effective from', decision: 'Decide by', billingFrom: 'New first payment date', billingEvery: 'New billing cycle',
    due: 'Due on', status: 'Status', paidOn: 'Paid on', coveredUntil: 'Paid until', note: 'Note', role: 'Role', days: 'Valid for', login: 'Username or email', password: 'Password',
  },
  tracking: {manual: 'Confirm manually', auto: 'Assume paid automatically'},
  priceHint: 'Price, plan and provider are changed in the terms of the contract, so the history is kept.',
  renewalHint: 'The last day to cancel is derived from renewal and notice period. An override applies to the next renewal only. Your contract is authoritative, this is not legal advice.',
  billingChange: 'Change the payment day or billing cycle', none: 'none', once: 'one-off', count: 'Count', unit: 'Unit',
  nextPayment: 'Next payment', nextDeadline: 'Cancel by', nextRenewal: 'Renews on',
  period: 'Period', price: 'Price', every: 'Cycle', actions: 'Actions', now: 'current', planned: 'scheduled', since: 'since {date}', fromDate: 'from {date}',
  change: 'Record a change', changeTitle: 'Change of provider, plan or price', correct: 'Correct', correction: 'Correct terms', withdraw: 'Withdraw',
  cancellation: 'Cancellation', cancellations: {sent: 'cancelled', confirmed: 'cancellation confirmed'}, recordCancellation: 'Record cancellation', editCancellation: 'Edit cancellation',
  cancellationHint: 'SubsMan sends nothing to the provider. Record what you have sent and what has been confirmed. With the confirmation the contract ends on the confirmed day.',
  withdrawCancellation: 'Remove record', confirmWithdrawCancellation: 'Remove the record of the cancellation? An entered end date stays, you can change it with “Edit”.', notConfirmed: 'not confirmed yet', confirmedEnd: 'Confirmed end date',
  letter: 'Cancellation letter', letterHint: 'Check date and notice period before sending it. Your address is stored for further letters, the other details are not.', print: 'Print or save as PDF',
  letterSubject: 'Cancellation: {name}', letterArea: 'Kind of contract', letterAdd: 'Add sentences', letterAddHint: 'A second click removes the sentence again. SubsMan does not check whether you have a special right to cancel.', letterNextDate: 'at the earliest possible date', letterDate: 'with effect from {date}, or otherwise at the earliest possible date',
  letterGreeting: 'Dear Sir or Madam,', letterOpening: 'I hereby cancel {what} “{name}” {when}.',
  letterConfirm: 'Please confirm the cancellation and the day the contract ends in writing.', letterClosing: 'Yours faithfully',
  letterAreas: {
    general: {label: 'General', what: 'the contract', reference: 'Customer or contract number', detail: ''},
    mobile: {label: 'Mobile phone', what: 'the mobile phone contract', reference: 'Customer or contract number', detail: 'Phone number'},
    internet: {label: 'Internet and landline', what: 'the internet and phone contract', reference: 'Customer or contract number', detail: 'Phone number'},
    electricity: {label: 'Electricity', what: 'the electricity contract', reference: 'Customer or contract number', detail: 'Meter number'},
    gas: {label: 'Gas', what: 'the gas contract', reference: 'Customer or contract number', detail: 'Meter number'},
    car: {label: 'Car insurance', what: 'the car insurance', reference: 'Policy number', detail: 'Number plate'},
    insurance: {label: 'Other insurance', what: 'the insurance contract', reference: 'Policy number', detail: ''},
    membership: {label: 'Gym and club', what: 'the membership', reference: 'Membership number', detail: ''},
    press: {label: 'Newspaper and magazine', what: 'the subscription', reference: 'Customer or subscription number', detail: ''},
    media: {label: 'Streaming and pay TV', what: 'the subscription', reference: 'Customer or contract number', detail: ''},
  },
  letterSentences: {
    debit: {label: 'Revoke direct debit', text: 'I revoke any SEPA direct debit mandate as of the end of the contract.'},
    noContact: {label: 'No advertising', text: 'Please do not call me or send me offers to win me back as a customer.'},
    erase: {label: 'Erase data', text: 'Please erase my personal data after the contract has ended, unless you are obliged to keep it.'},
    death: {label: 'Death', text: 'The person named in the contract has died. I therefore cancel for cause, or otherwise at the date stated above. A copy of the death certificate is enclosed.'},
    price: {label: 'Price increase', text: 'You have announced a price increase. I therefore cancel for cause as of the day it takes effect, or otherwise at the date stated above.'},
    premium: {label: 'Higher contribution', text: 'You have announced a higher contribution. I therefore cancel for cause as of the day it takes effect, or otherwise at the date stated above.'},
    number: {label: 'Keep phone number', text: 'I would like to take my phone number to another provider. Please release it for that purpose.'},
    extended: {label: 'Renewed automatically', text: 'If the contract has already been renewed automatically, I cancel it with one month’s notice.'},
    unavailable: {label: 'Moving without service', text: 'I am moving. If you do not offer the agreed service at my new address, I cancel for cause with one month’s notice.'},
    hardware: {label: 'Return devices', text: 'Please let me know which rented devices I should return, by when and to which address.'},
    finalBill: {label: 'Final bill', text: 'Please send me a final bill and pay out any credit balance.'},
    meter: {label: 'Meter reading', text: 'I will send you the meter reading at the end of the supply.'},
    moving: {label: 'Moving', text: 'I am moving. I therefore cancel for cause as of the day I move out, with at least six weeks’ notice, or otherwise at the date stated above.'},
    noClaims: {label: 'No-claims class', text: 'Please confirm my no-claims class to my new insurer on request.'},
    claim: {label: 'Insurance claim', text: 'Following the claim you handled most recently, I cancel for cause with immediate effect, or otherwise at the date stated above.'},
    health: {label: 'Illness', text: 'For health reasons I am permanently unable to use your offer. I therefore cancel for cause, or otherwise at the date stated above. A medical certificate is enclosed.'},
  },
  open: 'Open payments', history: 'Payment history', noHistory: 'No payments recorded yet.', openState: 'Open', paid: 'Paid', skipped: 'Skipped',
  markPaid: 'Mark as paid', markSkipped: 'Mark as skipped', recordTitle: 'Payment of {date}', adjust: 'Adjust', reopen: 'Reopen', automatic: 'automatic',
  states: {active: 'active', upcoming: 'starts later', suspended: 'paused', ended: 'ended'},
  search: 'Search', filter: 'Filter', all: 'All', unassigned: 'Not set', sortBy: 'Sort by', reverse: 'Reverse order', resetFilters: 'Remove all filters', activeFilters: 'Active filters', removeFilter: 'Remove filter: {name}', filterHint: 'Several values of a field mean “or”, different fields mean “and”.',
  stateFilters: {current: 'Current', open: 'Open payments', cancelled: 'Cancelled', suspended: 'Paused', upcoming: 'Starts later', ended: 'Ended', all: 'All'},
  sortings: {name: 'Name', nextPayment: 'Next payment', nextDeadline: 'Cancellation deadline', price: 'Price per year', category: 'Category', profile: 'Profile', paymentMethod: 'Payment method', provider: 'Provider'},
  groupBy: 'Group by', empty: 'No contracts yet.', noMatch: 'No contract matches these filters.', noPrice: 'No current price',
  perMonth: 'per month', perYear: 'per year', openCount: '{count} open', shown: '{count} contracts',
  overdue: 'Open payments', next30: 'Within 30 days', next90: 'Within 90 days', later: 'Later', emptyAgenda: 'Nothing coming up.',
  agendaLayout: 'Schedule layout', agendaLayouts: {list: 'List', calendar: 'Monthly calendar'}, previousMonth: 'Previous month', nextMonth: 'Next month', wholeMonth: 'Whole month', noEvents: 'No events.',
  statisticsHint: 'The period applies to payments by month and recurring cost per month. Totals, shares and budgets: current contracts at today’s price, without one-off payments and paused contracts. Payments by month: recorded amounts, otherwise the price on the due date, including one-off payments. When converting, past months use the rate of the day of the charge, all others the latest one.',
  totalsIn: 'Totals in', eachCurrency: 'each currency', convertedHint: 'Converted with the ECB reference rates of {date}.',
  runningContracts: 'Running contracts', perDay: 'Per day', peakMonth: 'Most expensive month of the period', shares: 'Shares', mostExpensive: 'Most expensive contracts',
  paymentsByMonth: 'Payments by month', chartPeriods: {next: 'Next 12 months', last: 'Last 12 months', month: 'Month', quarter: 'Quarter', year: 'Year', custom: 'Custom period'}, range: {from: 'From', to: 'To'}, month: 'Month', year: 'Year', show: 'Show', earlier: 'Previous period', laterPeriod: 'Next period',
  paymentsTotal: 'Total of the period', pickMonth: 'Select a month to see its contracts.', others: 'Others', total: 'Total', sinceLastMonth: '{amount} from the previous month', fromTo: 'from {from} to {to}.', values: 'Show values',
  costTrend: 'Recurring cost per month', costTrendHint: 'All cycles converted to one month, as of the end of each month. Dashed: planned development.', budgetLine: 'Red: your overall budget.',
  budgets: 'Budgets', budget: 'Budget', budgetFor: 'Applies to', allContracts: 'All contracts', budgetAmount: 'Amount per month', noBudgets: 'No budget set yet.',
  budgetUsed: '{used} of {limit} per month', budgetLeft: '{amount} left', budgetOver: '{amount} over budget', confirmBudget: 'Delete the budget “{name}”?', confirmDeleteBudget: 'The budget of this category is deleted, too.',
  budgetHint: 'Compared with the recurring cost per month. A yearly payment counts with one twelfth.',
  calendar: 'Calendar', calendarHint: 'Show dates in your calendar program, as a subscription or a single download (iCal). It contains contract names, type and date, no amounts.',
  calendarCreate: 'Create subscription address', calendarRenew: 'Create new subscription address', calendarRevoke: 'End subscription', calendarDownload: 'Download iCal file', calendarAddress: 'Subscription address',
  calendarSecret: 'Anyone who knows this address can see your dates. It is only shown now.', calendarActive: 'A subscription is active. A new address replaces the current one.',
  confirmCalendarRenew: 'Create a new address? Calendars using the current one will no longer be updated.', confirmCalendarRevoke: 'End the subscription? Calendars using this address will no longer be updated.', copy: 'Copy', copied: 'Copied',
  emptyStatistics: 'No recurring costs.', themes: {auto: 'System', light: 'Light', dark: 'Dark'},
  events: {Zahlung: 'Payment', Kündigungsfrist: 'Cancel by', Verlängerung: 'Renewal', Tarifänderung: 'New terms', Entscheidungsfrist: 'Decide by'},
  roles: {viewer: 'Viewer', editor: 'Editor', admin: 'Admin'}, newPasswordHint: 'At least 12 characters.',
  roleHints: {viewer: 'sees shared contracts and has none of its own', editor: 'manages its own contracts', admin: 'manages its own contracts and the accounts'},
  role: 'Role', contractsOf: 'Contracts of', ownContracts: 'My contracts', readOnly: 'Shared, view only.', noShares: 'Nobody has shared contracts with you yet. Ask someone with contracts to add you under “Sharing”: {name}',
  sharing: 'Sharing', sharingHint: 'These accounts see all your contracts including amounts and notes. They cannot change anything.', noViewers: 'Your contracts are not shared with anyone.',
  addViewer: 'Username or email of the account', share: 'Share', endShare: 'Stop sharing', confirmEndShare: '{name} will no longer see your contracts. Stop sharing?',
  users: 'Accounts', usersHint: 'Admins do not see contracts of other accounts. Only the owner of the contracts can share them.', you: 'your account', blocked: 'blocked', block: 'Block', unblock: 'Unblock',
  confirmBlock: 'Block {name}? The account is signed out at once, its calendar subscription, reminders and shared contracts are suspended.',
  confirmRemoveUser: 'Delete {name} for good? All contracts, payments and shares of this account will be lost. To end access only, use “Block”. Type the name to delete it: {name}',
  confirmRole: {viewer: 'Make {name} a viewer? Contracts of the account stay stored but can only be reached again once it is an editor.', admin: 'Make {name} an admin? The account can then change roles, block and invite.'},
  sendReset: 'Reset password', confirmReset: 'Send a link for a new password to {email}? It is valid for one day.', resetSent: 'The link is on its way to {email}.',
  invitations: 'Open invitations', noInvitations: 'No open invitations.', invite: 'Invite', inviteName: 'For whom', duration: 'Valid for', days: {1: '1 day', 7: '7 days', 30: '30 days'},
  inviteShare: 'May see my contracts', seesYours: 'sees the contracts of the inviting account', validUntil: 'valid until {date}', invitedBy: 'invited by {name}', joinedOn: 'joined on {date}', confirmWithdrawInvite: 'Withdraw the invitation for {name}? The link will stop working.',
  inviteEmail: 'Email (optional)', inviteEmailHint: 'With an address SubsMan sends the link itself. Without one you get it to copy.', inviteSent: 'The invitation is on its way to {email}.',
  inviteLink: 'Invitation link for {name}', inviteSecret: 'Send this link to this person only. It works once and is only shown now.',
  welcome: 'Welcome, {name}', welcomeHint: 'Choose how you sign in. Your role: {role}, {hint}.', resetTitle: 'New password for {name}', createAccount: 'Create account',
  calendarHintShared: 'The dates of these contracts as an iCal file. It contains contract names, type and date, no amounts.',
};

const units: Record<Locale, Record<Unit, [each: string, one: string, many: string]>> = {
  de: {day: ['täglich', 'Tag', 'Tage'], week: ['wöchentlich', 'Woche', 'Wochen'], month: ['monatlich', 'Monat', 'Monate'], year: ['jährlich', 'Jahr', 'Jahre']},
  en: {day: ['daily', 'day', 'days'], week: ['weekly', 'week', 'weeks'], month: ['monthly', 'month', 'months'], year: ['yearly', 'year', 'years']},
};

function initial(): Locale {
  try {
    const saved = localStorage.getItem('subsman.locale');
    if (saved === 'en' || saved === 'de') return saved;
  } catch { /* Storage is optional. */ }
  return navigator.language.startsWith('en') ? 'en' : 'de';
}
export const locale = writable<Locale>(initial());
export const text = derived(locale, lang => lang === 'en' ? en : de);
locale.subscribe(lang => { document.documentElement.lang = lang; });
export function selectLanguage(value: string) {
  if (value !== 'de' && value !== 'en') return;
  locale.set(value);
  try { localStorage.setItem('subsman.locale', value); } catch { /* Session only. */ }
}
export function dateLabel(iso: string | null, lang: Locale) {
  if (!iso) return '–';
  return new Intl.DateTimeFormat(lang === 'de' ? 'de-DE' : 'en-GB', {dateStyle: 'medium', timeZone: 'UTC'}).format(new Date(`${iso}T00:00:00Z`));
}
/** Date and time of day in the time zone of the reader. */
export function momentLabel(moment: string, lang: Locale) {
  return new Date(moment).toLocaleString(lang === 'de' ? 'de-DE' : 'en-GB', {dateStyle: 'medium', timeStyle: 'short'});
}
/** Label for a month such as "2026-12". */
export {monthLabel} from './months';
export function unitLabel(unit: Unit, count: number, lang: Locale) {
  return units[lang][unit][count === 1 ? 1 : 2];
}
/** "monatlich" or "alle 3 Monate"; without a cycle the text for one-off payments. */
export function cycleLabel(cycle: Cycle | null, lang: Locale) {
  if (!cycle) return (lang === 'de' ? de : en).once;
  const {count, unit} = cycle;
  if (count === 1) return units[lang][unit][0];
  return `${lang === 'de' ? 'alle' : 'every'} ${count} ${unitLabel(unit, count, lang)}`;
}
/** "3 Monate" for notice periods and contract terms. */
export function spanLabel(cycle: Cycle, lang: Locale) {
  return `${cycle.count} ${unitLabel(cycle.unit, cycle.count, lang)}`;
}
export function usesLabel(count: number, lang: Locale) {
  const {unused, oneContract, shown} = lang === 'de' ? de : en;
  return count === 0 ? unused : count === 1 ? oneContract : fill(shown, {count});
}
export {fill};
export function eventsLabel(count: number, lang: Locale) {
  if (lang === 'de') return count === 1 ? '1 Termin' : `${count} Termine`;
  return count === 1 ? '1 event' : `${count} events`;
}
