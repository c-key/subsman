<script lang="ts">
  import {text} from '../../lib/i18n';
  import LabelField from '../../lib/components/LabelField.svelte';
  import type {TermsDraft} from './drafts';
  let {draft = $bindable(), providers}: {draft: TermsDraft; providers: string[]} = $props();
  const currencies = ['EUR', 'USD', 'GBP', 'CHF'];
  const id = $props.id();
</script>
<div class="grid">
  <LabelField label={$text.fields.provider} bind:value={draft.provider} known={providers} />
  <label>{$text.fields.tier} <input maxlength="160" bind:value={draft.tier}></label>
</div>
<div class="grid">
  <label>{$text.fields.minor} <input required inputmode="decimal" autocomplete="off" placeholder="9,99" bind:value={draft.amount}></label>
  <label>{$text.fields.currency}
    <input class="upper" required pattern="[A-Za-z]{'{3}'}" maxlength="3" list="{id}-currencies" autocomplete="off" bind:value={draft.currency}></label>
  <datalist id="{id}-currencies">{#each currencies as currency}<option value={currency}></option>{/each}</datalist>
</div>
<label>{$text.fields.description} <textarea rows="2" maxlength="4000" bind:value={draft.description}></textarea></label>
