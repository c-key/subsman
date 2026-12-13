<script>
  import {onMount} from 'svelte';
  import {api, apiUrl} from './src/lib/api/client.js';
  import LoginForm from './src/features/auth/LoginForm.svelte';
  import ContractDetails from './src/features/contracts/ContractDetails.svelte';
  import ContractForm from './src/features/contracts/ContractForm.svelte';
  import ContractOverview from './src/features/contracts/ContractOverview.svelte';
  import './src/styles/app.css';

  let overview = $state(null);
  let contract = $state(null);
  let form = $state(null);
  let terms = $state(null);
  let error = $state('');
  let busy = $state(false);
  let ready = $state(false);

  async function run(task, initial = false) {
    if (busy) return;
    busy = true;
    error = '';
    try {
      await task();
    } catch (failure) {
      if (failure.status === 401) {
        overview = null;
        close();
      }
      if (!initial || failure.status !== 401) error = failure.message;
    } finally {
      busy = false;
      ready = true;
    }
  }

  async function refresh() { overview = await api('contracts'); }

  async function load(id) {
    contract = await api('contracts/' + id);
    form = null;
    terms = null;
  }

  function close() {
    contract = null;
    form = null;
    terms = null;
  }

  function login(credentials) {
    return run(async () => {
      await api('login', 'POST', credentials);
      await refresh();
    });
  }

  function logout() {
    return run(async () => {
      await api('logout', 'POST');
      overview = null;
      close();
    });
  }

  function newContract() {
    close();
    form = {name: '', start: overview.today, minor: 0, currency: 'EUR', tier: '', description: '', leadDays: 14};
  }

  function editContract() {
    terms = null;
    form = {...contract};
  }

  function editTerms(existing) {
    terms = existing ? {...existing, correction: true} : {from: overview.today, minor: 0, currency: 'EUR', tier: '', description: '', decision: ''};
  }

  function save() {
    return run(async () => {
      const id = contract ? contract.id : (await api('contracts', 'POST', form)).id;
      if (contract) await api('contracts/' + id, 'PUT', form);
      await refresh();
      await load(id);
    });
  }

  function saveTerms() {
    return run(async () => {
      const {id, revision} = contract;
      await api(`contracts/${id}/terms`, terms.correction ? 'PUT' : 'POST', {...terms, revision});
      await refresh();
      await load(id);
    });
  }

  function withdrawTerms(from) {
    if (!window.confirm(`Geplante Tarifänderung ab ${from} zurückziehen?`)) return;
    return run(async () => {
      const {id, revision} = contract;
      await api(`contracts/${id}/terms`, 'DELETE', {from, revision});
      await refresh();
      await load(id);
    });
  }

  onMount(() => { void run(refresh, true); });
</script>

<main>
  <h1>SubsMan</h1>
  {#if error}<p role="alert">{error}</p>{/if}
  {#if !ready}
    <p>Lädt …</p>
  {:else if !overview}
    <LoginForm {busy} onLogin={login} />
  {:else}
    <nav aria-label="Vertragsverwaltung">
      <button type="button" disabled={busy} onclick={newContract}>Neuer Vertrag</button>
      <a href={apiUrl('export')}>SQLite exportieren</a>
      <button type="button" disabled={busy} onclick={logout}>Abmelden</button>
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
