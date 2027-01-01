import {writable, derived} from 'svelte/store';
import type {Cycle, Unit} from './api/types';
import {fill} from './fill';

export type Locale = 'de' | 'en';
const de = {
  language: 'Sprache', theme: 'Darstellung', loading: 'Lädt …', login: 'Anmelden', loginName: 'Benutzername oder E-Mail', menu: 'Menü', signedInAs: 'Angemeldet als',
  myData: 'Meine Daten', signIn: 'Anmeldung und Erinnerungen', changePassword: 'Passwort ändern', repeatPassword: 'Neues Passwort wiederholen', accountSaved: 'Deine Daten sind gespeichert.',
  usernameHint: '2 bis 40 Zeichen: Buchstaben ohne Umlaute, Ziffern, Punkt, Binde- und Unterstrich. Leer lassen, um nur die E-Mail zu nutzen.',
  emailHint: 'An diese Adresse gehen auch die Erinnerungen.', passwordHint: 'Mindestens 12 Zeichen. Andere Geräte werden abgemeldet.',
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
    tag: 'Tags', tags: 'Tags', leadDays: 'Tage vorher', reminders: 'Per E-Mail erinnern', category: 'Kategorie', profile: 'Profil', color: 'Farbe', image: 'Bild', notes: 'Notiz', link: 'Link',
    sentOn: 'Gekündigt am', confirmedOn: 'Bestätigt am', recipient: 'Anschrift des Anbieters', reference: 'Kunden- oder Vertragsnummer', sender: 'Dein Name und deine Anschrift', subject: 'Betreff', letterText: 'Text',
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
  letterSubject: 'Kündigung: {name}', letterReference: 'Kunden- oder Vertragsnummer: {reference}', letterNextDate: 'zum nächstmöglichen Zeitpunkt', letterDate: 'zum {date}, hilfsweise zum nächstmöglichen Zeitpunkt',
  letterBody: 'Sehr geehrte Damen und Herren,\n\nhiermit kündige ich den Vertrag „{name}“ {when}.\n\nBitte bestätigen Sie mir die Kündigung und den Tag, an dem der Vertrag endet, schriftlich.\n\nMit freundlichen Grüßen',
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
  inviteShare: 'Darf meine Verträge sehen', seesYours: 'sieht die Verträge des einladenden Kontos', validUntil: 'gültig bis {date}', confirmWithdrawInvite: 'Einladung für {name} zurückziehen? Der Link gilt dann nicht mehr.',
  inviteLink: 'Einladungslink für {name}', inviteSecret: 'Schick den Link nur dieser Person. Er gilt einmal und wird nur jetzt angezeigt.',
  welcome: 'Willkommen, {name}', welcomeHint: 'Lege deine Anmeldung fest. Deine Rolle: {role}, {hint}.', resetTitle: 'Neues Passwort für {name}', createAccount: 'Konto anlegen',
  calendarHintShared: 'Die Termine dieser Verträge als iCal-Datei. Enthalten sind Vertragsnamen, Art und Datum, keine Beträge.',
};
const en: typeof de = {
  language: 'Language', theme: 'Appearance', loading: 'Loading …', login: 'Sign in', loginName: 'Username or email', menu: 'Menu', signedInAs: 'Signed in as',
  myData: 'My data', signIn: 'Sign-in and reminders', changePassword: 'Change password', repeatPassword: 'Repeat new password', accountSaved: 'Your data has been saved.',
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
    tag: 'Tags', tags: 'Tags', leadDays: 'Days in advance', reminders: 'Remind by email', category: 'Category', profile: 'Profile', color: 'Colour', image: 'Picture', notes: 'Notes', link: 'Link',
    sentOn: 'Cancelled on', confirmedOn: 'Confirmed on', recipient: 'Address of the provider', reference: 'Customer or contract number', sender: 'Your name and address', subject: 'Subject', letterText: 'Text',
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
  letterSubject: 'Cancellation: {name}', letterReference: 'Customer or contract number: {reference}', letterNextDate: 'at the earliest possible date', letterDate: 'with effect from {date}, or otherwise at the earliest possible date',
  letterBody: 'Dear Sir or Madam,\n\nI hereby cancel the contract “{name}” {when}.\n\nPlease confirm the cancellation and the day the contract ends in writing.\n\nYours faithfully',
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
  inviteShare: 'May see my contracts', seesYours: 'sees the contracts of the inviting account', validUntil: 'valid until {date}', confirmWithdrawInvite: 'Withdraw the invitation for {name}? The link will stop working.',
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
