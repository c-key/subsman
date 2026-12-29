<script lang="ts">
  import {onMount} from 'svelte';
  import {api} from '../../lib/api/client.js';
  import type {Person} from '../../lib/api/types';
  import {focusHeading} from '../../lib/focus';
  import {fill, text} from '../../lib/i18n';

  let {busy, run}: {busy: boolean; run: (task: () => Promise<void>) => Promise<void>} = $props();
  let viewers = $state<Person[] | null>(null);
  let login = $state('');

  async function load() { viewers = (await api<{viewers: Person[]}>('shares')).viewers; }
  function add() {
    return run(async () => { await api('shares', 'POST', {login}); login = ''; await load(); });
  }
  function remove({id, name}: Person) {
    if (!window.confirm(fill($text.confirmEndShare, {name}))) return;
    return run(async () => { await api('shares/' + id, 'DELETE'); await load(); });
  }
  onMount(() => { void run(load); });
</script>
<section class="panel" aria-labelledby="sharing-title">
  <h2 id="sharing-title" {@attach focusHeading}>{$text.sharing}</h2>
  <p>{$text.sharingHint}</p>
  {#if viewers?.length}<ul class="people">
    {#each viewers as viewer (viewer.id)}
      <li><strong>{viewer.name}</strong>
        <button class="text danger" type="button" disabled={busy} aria-label="{$text.endShare}: {viewer.name}" onclick={() => remove(viewer)}>{$text.endShare}</button></li>
    {/each}
  </ul>{:else if viewers}<p>{$text.noViewers}</p>{/if}
  <form class="toolbar" onsubmit={(event) => { event.preventDefault(); void add(); }}>
    <label>{$text.addViewer} <input required maxlength="254" autocomplete="off" autocapitalize="none" spellcheck="false" bind:value={login}></label>
    <button disabled={busy}>{$text.share}</button>
  </form>
</section>
