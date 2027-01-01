import type {AgendaEvent} from '../../lib/api/types';

export type AgendaGroups = Record<'next30' | 'next90' | 'later', AgendaEvent[]>;

const days = (from: string, to: string) => (Date.parse(to) - Date.parse(from)) / 86_400_000;

export function groupEvents(events: AgendaEvent[], today: string): AgendaGroups {
  const groups: AgendaGroups = {next30: [], next90: [], later: []};
  for (const event of events) {
    const distance = days(today, event.date);
    groups[distance <= 30 ? 'next30' : distance <= 90 ? 'next90' : 'later'].push(event);
  }
  return groups;
}
