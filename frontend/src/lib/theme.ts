import {writable} from 'svelte/store';

export const themes = ['auto', 'light', 'dark'] as const;
export type Theme = typeof themes[number];

function initial(): Theme {
  try {
    const saved = localStorage.getItem('subsman.theme');
    if (saved === 'light' || saved === 'dark') return saved;
  } catch { /* Storage is optional. */ }
  return 'auto';
}
export const theme = writable<Theme>(initial());
theme.subscribe(value => {
  // Without the attribute Pico follows the system setting.
  if (value === 'auto') delete document.documentElement.dataset.theme;
  else document.documentElement.dataset.theme = value;
});
export function selectTheme(value: Theme) {
  theme.set(value);
  try { localStorage.setItem('subsman.theme', value); } catch { /* Session only. */ }
}
