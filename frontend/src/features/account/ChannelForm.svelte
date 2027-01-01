<script lang="ts">
  import {untrack} from 'svelte';
  import type {Channel} from '../../lib/api/types';
  import {text} from '../../lib/i18n';

  interface Props {channel: Channel; busy: boolean; onSave: (channel: Channel) => Promise<boolean>}
  let {channel, busy, onSave}: Props = $props();
  const id = $props.id();
  const kinds: Channel['kind'][] = ['', 'ntfy', 'webhook'];
  let draft = $state<Channel>(untrack(() => ({...channel})));
  let saved = $state(false);

  async function save() {
    saved = false;
    saved = await onSave({kind: draft.kind, address: draft.kind ? draft.address.trim() : ''});
  }
</script>
<form onsubmit={(event) => { event.preventDefault(); void save(); }} oninput={() => { saved = false; }}>
  {#if saved}<p role="status"><mark>{$text.channelSaved}</mark></p>{/if}
  <label for="{id}-kind">{$text.channel}</label>
  <select id="{id}-kind" bind:value={draft.kind}>{#each kinds as kind}<option value={kind}>{$text.channels[kind]}</option>{/each}</select>
  {#if draft.kind}
    <label for="{id}-address">{$text.fields.channel}</label>
    <input id="{id}-address" aria-describedby="{id}-address-hint" type="url" required maxlength="1000" autocomplete="off" bind:value={draft.address}>
    <small id="{id}-address-hint">{$text.channelHints[draft.kind]} {$text.channelPrivacy}</small>
  {/if}
  {#if draft.kind || channel.kind}<div class="actions"><button disabled={busy}>{$text.save}</button></div>{/if}
</form>
