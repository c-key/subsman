<script lang="ts">
  import {onMount} from 'svelte';
  import {errorMessage} from './src/lib/api/errors';
  import {api, apiUrl} from './src/lib/api/client.js';
  import type {Contract, ContractDraft, Credentials, Overview, Terms, TermsDraft} from './src/lib/api/types';
  import {text, locale, dateLabel, selectLanguage} from './src/lib/i18n';
  import LoginForm from './src/features/auth/LoginForm.svelte';
  import ContractDetails from './src/features/contracts/ContractDetails.svelte';
  import ContractForm from './src/features/contracts/ContractForm.svelte';
  import ContractOverview from './src/features/contracts/ContractOverview.svelte';

  let overview = $state<Overview | null>(null);
  let contract = $state<Contract | null>(null);
  let form = $state<ContractDraft | null>(null);
  let terms = $state<TermsDraft | null>(null);
  let error = $state('');
  let busy = $state(false);
  let ready = $state(false);

  async function run(task: () => Promise<void>, initial = false) {
    if (busy) return;
    busy = true;
    error = '';
    try {
      await task();
    } catch (failure) {
      const unauthorized = failure instanceof Error && 'status' in failure && failure.status === 401;
      if (unauthorized) { overview = null; close(); }
      if (!initial || !unauthorized) {
        error = failure instanceof Error && 'code' in failure && typeof failure.code === 'string' ? failure.code : 'unknown';
      }
    } finally { busy = false; ready = true; }
  }

  async function refresh() { overview = await api<Overview>('contracts'); }
  async function load(id: string) {
    contract = await api<Contract>('contracts/' + id);
    form = null;
    terms = null;
  }
  function close() { contract = null; form = null; terms = null; }
  function login(credentials: Credentials) {
    return run(async () => { await api('login', 'POST', credentials); await refresh(); });
  }
  function logout() {
    return run(async () => { await api('logout', 'POST'); overview = null; close(); });
  }
  function newContract() {
    if (!overview) return;
    close();
    form = {name: '', start: overview.today, minor: 0, currency: 'EUR', tier: '', description: '', leadDays: 14};
  }
  function editContract() {
    if (!contract) return;
    terms = null;
    const {name, start, payment, paymentMonths, renewal, cancelBy, ends, leadDays} = contract;
    form = {name, start, payment, paymentMonths, renewal, cancelBy, ends, leadDays, minor: 0, currency: 'EUR', tier: '', description: ''};
  }
  function editTerms(existing: Terms | null) {
    if (!overview) return;
    terms = existing ? {...existing, correction: true} : {from: overview.today, minor: 0, currency: 'EUR', tier: '', description: '', decision: ''};
  }
  function save() {
    return run(async () => {
      if (!form) return;
      let id: string;
      if (contract) {
        id = contract.id;
        const {name, start, payment, paymentMonths, renewal, cancelBy, ends, leadDays} = form;
        await api('contracts/' + id, 'PUT', {name, start, payment, paymentMonths, renewal, cancelBy, ends, leadDays, revision: contract.revision});
      } else {
        id = (await api<{id:string}>('contracts', 'POST', form)).id;
      }
      form = null;
      await refresh();
      await load(id);
    });
  }
  function saveTerms() {
    return run(async () => {
      if (!contract || !terms) return;
      const {id, revision} = contract;
      await api(`contracts/${id}/terms`, terms.correction ? 'PUT' : 'POST', {...terms, revision});
      terms = null;
      await refresh();
      await load(id);
    });
  }
  function withdrawTerms(from: string) {
    if (!window.confirm($text.confirm.replace('{date}',dateLabel(from,$locale)))) return;
    return run(async () => {
      if (!contract) return;
      const {id, revision} = contract;
      await api(`contracts/${id}/terms`, 'DELETE', {from, revision});
      await refresh();
      await load(id);
    });
  }
  onMount(() => { void run(refresh, true); });
</script>

<main class="container">
  <header class="masthead">
    <h1>SubsMan</h1>
    <select aria-label={$text.language} value={$locale} onchange={(e) => selectLanguage(e.currentTarget.value)}>
      <option value="de">Deutsch</option><option value="en">English</option>
    </select>
  </header>
  {#if error}<p role="alert">{errorMessage(error, $locale)}</p>{/if}
  {#if !ready}
    <p aria-busy="true">{$text.loading}</p>
  {:else if !overview}
    <LoginForm {busy} onLogin={login} />
  {:else}
    <nav class="actions" aria-label={$text.manage}>
      <button type="button" disabled={busy} onclick={newContract}>{$text.create}</button>
      <a href={apiUrl('export')}>{$text.exportDb}</a>
      <button class="secondary outline" type="button" disabled={busy} onclick={logout}>{$text.logout}</button>
    </nav>
    {#if form}
      <ContractForm bind:draft={form} editing={!!contract} {busy} onSave={save} onCancel={() => { form = null; }} />
    {:else if contract}
      <ContractDetails {contract} today={overview.today} {busy} bind:draft={terms}
        onEdit={editContract} onClose={close} onEditTerms={editTerms} onWithdrawTerms={withdrawTerms}
        onSaveTerms={saveTerms} onCancelTerms={() => { terms = null; }} />
    {/if}
    <ContractOverview {overview} {busy} onOpen={(id) => run(() => load(id))} />
  {/if}
</main>
