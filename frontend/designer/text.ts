import {derived} from 'svelte/store';
import {locale} from '../src/lib/i18n';

const de = {
  title: 'Design-Editor', open: 'Öffnen', folder: 'Name des Ordners', folderHint: 'Kleinbuchstaben, Ziffern und Bindestrich. Ein neuer Name legt eine Kopie an.', labels: {de: 'Bezeichnung auf Deutsch', en: 'Bezeichnung auf Englisch'},
  parts: 'Teile des Designs', colors: 'Farben', icons: 'Icons', light: 'Hell', dark: 'Dunkel', both: 'Beide', mode: 'Darstellung der Vorschau', width: 'Breite der Vorschau', desktop: 'Volle Breite', phone: 'Handy',
  page: 'Seite der Vorschau', app: 'App', signIn: 'Anmeldung', preview: 'Vorschau', sampleHint: 'Beispieldaten. Eingaben in der Vorschau werden nicht gespeichert.',
  groups: {areas: 'Flächen', controls: 'Bedienung', confirm: 'Bestätigen', charts: 'Diagramme'},
  names: {
    page: 'Hintergrund', surface: 'Kacheln und Dialoge', field: 'Eingabefelder', accent: 'Links und Auswahl', 'accent-hover': 'Links bei Berührung', 'accent-fill': 'Schaltflächen', 'accent-fill-hover': 'Schaltflächen bei Berührung', 'on-accent': 'Text auf Schaltflächen',
    positive: 'Bezahlt', 'positive-hover': 'Bezahlt bei Berührung', 'on-positive': 'Text auf Bezahlt',
    'series-0': 'Reihe 1', 'series-1': 'Reihe 2', 'series-2': 'Reihe 3', 'series-3': 'Reihe 4', 'series-4': 'Reihe 5', 'series-5': 'Reihe 6', 'series-6': 'Reihe 7', 'series-7': 'Übrige',
  } as Record<string, string>,
  swatch: 'Farben im Auswahlknopf', first: 'erste', second: 'zweite', shape: 'Form', corner: 'Rundung der Ecken', filter: 'Filter für alle Icons', filters: {'': 'keiner', 'grayscale(1)': 'Grau', 'sepia(.7)': 'Sepia', 'saturate(.5)': 'Blass'} as Record<string, string>,
  readable: 'Lesbarkeit', allReadable: 'Alle geprüften Texte haben genug Kontrast.', weak: '{text} auf {background}, {mode}: {ratio} statt mindestens 4,5',
  reset: 'Zurücksetzen', save: 'Speichern', saved: 'Gespeichert unter frontend/src/designs/{name}. Nach dem nächsten Build steht das Design unter „Meine Daten“.',
  overwrite: 'Das Design „{name}“ gibt es schon. Überschreiben?', discard: 'Ungespeicherte Änderungen verwerfen?', failed: 'Speichern hat nicht geklappt. Läuft der Entwicklungsserver noch?', incomplete: 'Bitte Ordnername und beide Bezeichnungen ausfüllen. „standard“ ist vergeben.',
  iconHint: 'SVG-Dateien, am besten quadratisch mit viewBox. Was du nicht ersetzt, bleibt wie im Standard.', many: 'Mehrere Dateien ersetzen', manyHint: 'Dateinamen wie im Standard, z. B. bank.svg.', replace: 'Ersetzen', original: 'Vorlage laden',
  replaced: 'Ersetzt', used: 'In der Vorschau', results: 'Treffer', limited: '{count} von {total} angezeigt', refused: 'Nicht übernommen: {names}. Erlaubt sind SVG-Dateien bis 200 KB mit bekanntem Namen, ohne Skripte, Styles, eingebettete Bilder und Verweise nach außen.',
};
const en: typeof de = {
  title: 'Design editor', open: 'Open', folder: 'Folder name', folderHint: 'Lower-case letters, digits and hyphens. A new name creates a copy.', labels: {de: 'Name in German', en: 'Name in English'},
  parts: 'Parts of the design', colors: 'Colours', icons: 'Icons', light: 'Light', dark: 'Dark', both: 'Both', mode: 'Appearance of the preview', width: 'Width of the preview', desktop: 'Full width', phone: 'Phone',
  page: 'Page of the preview', app: 'App', signIn: 'Sign-in', preview: 'Preview', sampleHint: 'Sample data. Nothing you enter in the preview is stored.',
  groups: {areas: 'Areas', controls: 'Controls', confirm: 'Confirm', charts: 'Charts'},
  names: {
    page: 'Background', surface: 'Cards and dialogs', field: 'Input fields', accent: 'Links and selection', 'accent-hover': 'Links on hover', 'accent-fill': 'Buttons', 'accent-fill-hover': 'Buttons on hover', 'on-accent': 'Text on buttons',
    positive: 'Paid', 'positive-hover': 'Paid on hover', 'on-positive': 'Text on paid',
    'series-0': 'Series 1', 'series-1': 'Series 2', 'series-2': 'Series 3', 'series-3': 'Series 4', 'series-4': 'Series 5', 'series-5': 'Series 6', 'series-6': 'Series 7', 'series-7': 'Others',
  },
  swatch: 'Colours of the choice', first: 'first', second: 'second', shape: 'Shape', corner: 'Rounded corners', filter: 'Filter for all icons', filters: {'': 'none', 'grayscale(1)': 'Grey', 'sepia(.7)': 'Sepia', 'saturate(.5)': 'Pale'},
  readable: 'Readability', allReadable: 'All checked texts have enough contrast.', weak: '{text} on {background}, {mode}: {ratio} instead of at least 4.5',
  reset: 'Reset', save: 'Save', saved: 'Saved in frontend/src/designs/{name}. After the next build the design is offered under “My data”.',
  overwrite: 'The design “{name}” already exists. Overwrite it?', discard: 'Discard unsaved changes?', failed: 'Saving failed. Is the development server still running?', incomplete: 'Please fill in the folder name and both names. “standard” is taken.',
  iconHint: 'SVG files, ideally square with a viewBox. Whatever you do not replace stays as in the standard.', many: 'Replace several files', manyHint: 'File names as in the standard, for example bank.svg.', replace: 'Replace', original: 'Get original',
  replaced: 'Replaced', used: 'In the preview', results: 'Results', limited: '{count} of {total} shown', refused: 'Not accepted: {names}. SVG files up to 200 KB with a known name are allowed, without scripts, styles, embedded images and external links.',
};
export const words = derived(locale, lang => lang === 'en' ? en : de);
