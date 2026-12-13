<script>
  import {formatPrice} from './formatPrice.js';
  import TermsFields from './TermsFields.svelte';
  let { contract, today, busy, draft = $bindable(), onEdit, onClose, onEditTerms, onWithdrawTerms, onSaveTerms, onCancelTerms } = $props();
</script>

<section class="panel">
  <h2>{contract.name}</h2>
  <p>Nächste Zahlung: {contract.nextPayment ?? '–'} · Kündigen bis: {contract.cancelBy ?? '–'}</p>
  <button type="button" disabled={busy} onclick={onEdit}>Vertrag bearbeiten</button>
  <button type="button" disabled={busy} onclick={() => onEditTerms(null)}>Tarifänderung erfassen</button>
  <button type="button" disabled={busy} onclick={onClose}>Schließen</button>
  <h3>Konditionen</h3>
  <ul>
    {#each contract.terms as terms (terms.from)}
      <li>
        <strong>{terms.from > today ? 'Geplant ab ' : 'Ab '}{terms.from}:</strong>
        {formatPrice(terms.minor, terms.currency)} {terms.tier}<br>
        {terms.description}
        {#if terms.decision}<br>Entscheidung bis: {terms.decision}{/if}
        <button type="button" disabled={busy} onclick={() => onEditTerms(terms)}>Korrigieren</button>
        {#if terms.from > today && terms.from !== contract.start}
          <button type="button" disabled={busy} onclick={() => onWithdrawTerms(terms.from)}>Zurückziehen</button>
        {/if}
      </li>
    {/each}
  </ul>
  {#if draft}
    <form class="panel" onsubmit={(event) => { event.preventDefault(); onSaveTerms(); }}>
      <h3>{draft.correction ? 'Konditionen korrigieren' : 'Tarifänderung'}</h3>
      <label>Wirksam ab <input type="date" required disabled={draft.correction} bind:value={draft.from}></label>
      <label>Entscheidung bis <input type="date" bind:value={draft.decision}></label>
      <TermsFields bind:draft change />
      <button disabled={busy}>Speichern</button>
      <button type="button" disabled={busy} onclick={onCancelTerms}>Abbrechen</button>
    </form>
  {/if}
</section>
