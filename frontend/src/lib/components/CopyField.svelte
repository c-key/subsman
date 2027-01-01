<script lang="ts">
  import {text} from '../i18n';

  let {label, value, hint}: {label: string; value: string; hint: string} = $props();
  const id = $props.id();
  let field = $state<HTMLInputElement>();
  let copied = $state('');

  // Copying needs HTTPS or localhost, otherwise the selected text can be copied by hand.
  async function copy() {
    field?.select();
    try { await navigator.clipboard.writeText(value); copied = value; } catch { copied = ''; }
  }
</script>
<label for={id}>{label}</label>
<input {id} readonly aria-describedby="{id}-hint" {value} bind:this={field}>
<small id="{id}-hint">{hint}</small>
<div class="actions"><button type="button" onclick={copy}>{copied === value ? $text.copied : $text.copy}</button></div>
