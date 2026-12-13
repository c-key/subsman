<script>
  import TermsFields from './TermsFields.svelte';
  let { draft = $bindable(), editing, busy, onSave, onCancel } = $props();
</script>

<form class="panel" onsubmit={(event) => { event.preventDefault(); onSave(); }}>
  <h2>{editing ? 'Vertrag bearbeiten' : 'Vertrag anlegen'}</h2>
  <label>Name <input required maxlength="180" bind:value={draft.name}></label>
  <label>Beginn <input type="date" required disabled={editing} bind:value={draft.start}></label>
  <label>Erster erfasster Zahlungstermin <input type="date" bind:value={draft.payment}></label>
  <label>Zahlungsintervall in Monaten (leer: einmalig) <input type="number" min="1" max="60" bind:value={draft.paymentMonths}></label>
  <label>Kündigen bis <input type="date" bind:value={draft.cancelBy}></label>
  <label>Verlängerung am <input type="date" bind:value={draft.renewal}></label>
  <label>Vertragsende <input type="date" bind:value={draft.ends}></label>
  <label>Erinnerung: Tage vorher <input type="number" required min="0" max="365" bind:value={draft.leadDays}></label>
  {#if !editing}<TermsFields bind:draft />{/if}
  <button disabled={busy}>Speichern</button>
  <button type="button" disabled={busy} onclick={onCancel}>Abbrechen</button>
</form>
