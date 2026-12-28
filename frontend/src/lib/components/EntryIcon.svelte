<script lang="ts">
  import type {EntryIcon} from '../api/types';
  import {iconUrl} from '../icons';

  let {kind, name, icons}: {kind: EntryIcon['kind']; name: string; icons: EntryIcon[]} = $props();
  const url = $derived(iconUrl(icons.find(i => i.kind === kind && i.name === name)?.icon));
</script>
<!-- Decorative, the name of the entry always stands next to it. -->
{#if url}<img class="icon" src={url} alt="">{/if}
