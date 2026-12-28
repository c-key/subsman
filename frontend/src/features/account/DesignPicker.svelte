<script lang="ts">
  import {design, designs} from '../../lib/design';
  import {locale, text} from '../../lib/i18n';

  let {busy, onSelect}: {busy: boolean; onSelect: (name: string) => void} = $props();
</script>
<section class="panel account-form">
  <h2>{$text.design}</h2>
  <p>{$text.designHint}</p>
  <div class="designs" role="group" aria-label={$text.design}>
    {#each designs as [name, {label, colors}] (name)}
      <button type="button" class="outline" aria-pressed={$design === name} disabled={busy} onclick={() => { if ($design !== name) onSelect(name); }}>
        <span class="swatch" aria-hidden="true" style:--first={colors[0]} style:--second={colors[1]}></span>{label[$locale]}</button>
    {/each}
  </div>
</section>
