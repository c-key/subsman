<script lang="ts">
  import {apiUrl} from '../../lib/api/client.js';
  import {editable} from '../../lib/access';
  import {locale, text} from '../../lib/i18n';
  import CopyField from '../../lib/components/CopyField.svelte';

  interface Props {active: boolean; calendarKey: string; busy: boolean; onCreate: () => void; onRevoke: () => void}
  let {active, calendarKey, busy, onCreate, onRevoke}: Props = $props();
  const id = $props.id();
  const language = $derived($locale === 'en' ? {lang: 'en'} : undefined);
  const address = $derived(calendarKey && new URL(apiUrl('calendar/' + calendarKey, language), window.location.href).href);
</script>
<section class="panel" aria-labelledby="{id}-title">
  <h2 id="{id}-title">{$text.calendar}</h2>
  <p>{$editable ? $text.calendarHint : $text.calendarHintShared}</p>
  {#if address}<CopyField label={$text.calendarAddress} value={address} hint={$text.calendarSecret} />
  {:else if active && $editable}<p>{$text.calendarActive}</p>{/if}
  <div class="actions">
    {#if $editable}
      {#if !address}<button type="button" disabled={busy} onclick={onCreate}>{active ? $text.calendarRenew : $text.calendarCreate}</button>{/if}
      {#if active}<button class="outline danger" type="button" disabled={busy} onclick={onRevoke}>{$text.calendarRevoke}</button>{/if}
    {/if}
    {#key $editable}<a href={apiUrl('calendar', language)}>{$text.calendarDownload}</a>{/key}
  </div>
</section>
