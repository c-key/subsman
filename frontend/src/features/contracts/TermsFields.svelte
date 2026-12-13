<script lang="ts">
  import type { Price } from '../../lib/api/types';
  import { text } from '../../lib/i18n';
  let { draft = $bindable(), change = false }: {draft: Price; change?: boolean} = $props();
</script>
<label>{$text.amount}
  <input type="number" required min="0" max="999999999" bind:value={draft.minor}>
</label>
<div class="grid">
  <label>{$text.currency} <input required pattern="[A-Z]{3}" maxlength="3" bind:value={draft.currency}></label>
  <label>{$text.tier} <input maxlength="160" bind:value={draft.tier}></label>
</div>
<label>{change ? $text.difference : $text.description} <textarea maxlength="4000" bind:value={draft.description}></textarea></label>
