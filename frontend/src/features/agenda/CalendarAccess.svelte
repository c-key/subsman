<script lang="ts">
  import {apiUrl} from '../../lib/api/client.js';
  import {locale, text} from '../../lib/i18n';

  interface Props {active: boolean; calendarKey: string; busy: boolean; onCreate: () => void; onRevoke: () => void}
  let {active, calendarKey, busy, onCreate, onRevoke}: Props = $props();
  const id = $props.id();
  let copied = $state(false);
  const language = $derived($locale === 'en' ? '&lang=en' : '');
  const address = $derived(calendarKey && new URL(apiUrl('calendar/' + calendarKey) + language, window.location.href).href);

  // Copying needs HTTPS or localhost, otherwise the selected text can be copied by hand.
  async function copy(field: HTMLInputElement | null) {
    field?.select();
    try { await navigator.clipboard.writeText(address); copied = true; } catch { copied = false; }
  }
</script>
<section class="panel" aria-labelledby="{id}-title">
  <h2 id="{id}-title">{$text.calendar}</h2>
  <p>{$text.calendarHint}</p>
  {#if address}
    <label for="{id}-address">{$text.calendarAddress}</label>
    <input id="{id}-address" readonly aria-describedby="{id}-hint" value={address}>
    <small id="{id}-hint">{$text.calendarSecret}</small>
  {:else if active}<p>{$text.calendarActive}</p>{/if}
  <div class="actions">
    {#if address}<button type="button" onclick={() => copy(document.querySelector<HTMLInputElement>(`#${CSS.escape(id)}-address`))}>{copied ? $text.copied : $text.copy}</button>
    {:else}<button type="button" disabled={busy} onclick={() => { copied = false; onCreate(); }}>{active ? $text.calendarRenew : $text.calendarCreate}</button>{/if}
    {#if active}<button class="outline danger" type="button" disabled={busy} onclick={onRevoke}>{$text.calendarRevoke}</button>{/if}
    <a href={apiUrl('calendar') + language}>{$text.calendarDownload}</a>
  </div>
</section>
