<script>
  let { draft = $bindable(), change = false } = $props();
</script>

<label>Betrag in kleinster Währungseinheit (z. B. 999 für 9,99 EUR)
  <input type="number" required min="0" max="999999999" bind:value={draft.minor}>
</label>
<label>Währung <input required pattern="[A-Z]{3}" maxlength="3" bind:value={draft.currency}></label>
<label>Tarif <input maxlength="160" bind:value={draft.tier}></label>
<label>{change ? 'Leistungsänderung' : 'Leistung'} <textarea maxlength="4000" bind:value={draft.description}></textarea></label>
