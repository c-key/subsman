<script lang="ts">
  import {fill, text} from '../i18n';
  import {compareNames} from '../sort';
  import LabelField from './LabelField.svelte';

  let {tags = $bindable(), known}: {tags: string[]; known: string[]} = $props();
  let value = $state('');
  let group: HTMLElement;

  function add(tag: string) {
    if (!tags.includes(tag)) tags = [...tags, tag].sort(compareNames);
    value = '';
  }
  function remove(tag: string) {
    tags = tags.filter(t => t !== tag);
    // The pressed button disappears.
    group.focus();
  }
</script>
<div role="group" tabindex="-1" aria-label={$text.fields.tags} bind:this={group}>
  <LabelField label={$text.addTag} bind:value known={known.filter(name => !tags.includes(name))} onCommit={add} />
  {#if tags.length}
    <div class="chips"><ul>
      {#each tags as tag (tag)}
        <li><span>{tag}</span><button type="button" aria-label={fill($text.removeTag, {name: tag})} title={fill($text.removeTag, {name: tag})} onclick={() => remove(tag)}>×</button></li>
      {/each}
    </ul></div>
  {/if}
</div>
