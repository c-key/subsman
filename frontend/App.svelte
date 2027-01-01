<script lang="ts">
  import {onMount, tick} from 'svelte';
  import {errorMessage} from './src/lib/api/errors';
  import {editable, owner, readLink} from './src/lib/access';
  import {api} from './src/lib/api/client.js';
  import type {AccountChange, AgendaLayout, AgendaMonth, Budget, Card, Channel, Contract, Costs, Credentials, EntryIcon, Layout, Logo, OpenedLink, OpenPayment, Overview, Payment, Profile, SignedIn, Stock, Terms} from './src/lib/api/types';
  import {dateLabel, fill, locale, selectLanguage, text, usesLabel} from './src/lib/i18n';
  import {amountText, parseAmount} from './src/lib/money';
  import {showDesign} from './src/lib/design';
  import {selectTheme, theme, themes} from './src/lib/theme';
  import AccountMenu from './src/lib/components/AccountMenu.svelte';
  import Symbol from './src/lib/components/Symbol.svelte';
  import RedeemForm, {type Registration} from './src/features/access/RedeemForm.svelte';
  import ShareManager from './src/features/access/ShareManager.svelte';
  import UserManager from './src/features/access/UserManager.svelte';
  import AccountForm from './src/features/account/AccountForm.svelte';
  import DesignPicker from './src/features/account/DesignPicker.svelte';
  import ReminderPanel from './src/features/account/ReminderPanel.svelte';
  import Agenda from './src/features/agenda/Agenda.svelte';
  import CalendarAccess from './src/features/agenda/CalendarAccess.svelte';
  import LoginForm from './src/features/auth/LoginForm.svelte';
  import CancellationPanel from './src/features/contracts/CancellationPanel.svelte';
  import ContractForm from './src/features/contracts/ContractForm.svelte';
  import ContractList from './src/features/contracts/ContractList.svelte';
  import ContractSummary from './src/features/contracts/ContractSummary.svelte';
  import PaymentHistory from './src/features/contracts/PaymentHistory.svelte';
  import TermsHistory from './src/features/contracts/TermsHistory.svelte';
  import LabelManager from './src/features/labels/LabelManager.svelte';
  import TemplateList from './src/features/labels/TemplateList.svelte';
  import {choose, type Period} from './src/features/statistics/period';
  import Statistics from './src/features/statistics/Statistics.svelte';
  import {changeDraft, cloneDraft, contractPayload, editDraft, emptyContract, termsDraft, termsPayload,
    type ContractDraft, type PaymentDraft, type TermsDraft} from './src/features/contracts/drafts';
  import {namesOf, noFilters, replaceFilter, type FilterKey, type Sorting} from './src/features/contracts/list';

  const views = ['contracts', 'agenda', 'statistics'] as const;
  type Failure = {code: string; field: string};

  let account = $state<SignedIn | null>(null);
  let link = $state<OpenedLink & {key: string} | null>(null);
  let overview = $state<Overview | null>(null);
  let costs = $state<Costs | null>(null);
  let period = $state<Period | null>(null);
  let agendaMonth = $state<AgendaMonth | null>(null);
  let calendarKey = $state('');
  let view = $state<typeof views[number] | 'account' | 'labels' | 'shares' | 'users'>('contracts');
  let saved = $state(false);
  /** Lists with input that leaving the page would discard. */
  let unsaved = $state<FilterKey[]>([]);
  let contract = $state<Contract | null>(null);
  let form = $state<ContractDraft | null>(null);
  let terms = $state<TermsDraft | null>(null);
  let payment = $state<PaymentDraft | null>(null);
  let filters = $state(noFilters());
  let sorting = $state<Sorting>('name');
  let descending = $state(false);
  let failure = $state<Failure | null>(null);
  let busy = $state(false);
  let ready = $state(false);

  const listing = $derived(!!overview && !contract && !link && view === 'contracts');
  const showsContracts = $derived((views as readonly string[]).includes(view));
  /** Whose contracts can be shown. A viewer has none of its own. */
  const stocks = $derived(!account ? [] : [...(account.role === 'viewer' ? [] : [{id: '', name: $text.ownContracts}]), ...account.shared]);

  async function run(task: () => Promise<void>, initial = false) {
    if (busy) return;
    const focused = document.activeElement;
    busy = true;
    failure = null;
    saved = false;
    try {
      await task();
    } catch (cause) {
      const {status = 0, code = 'unknown', field = ''} = cause as Partial<Failure & {status: number}>;
      if (status === 401) forget();
      // The role was changed or a share ended meanwhile.
      else if (code === 'access.denied' && account) await recover();
      if (!initial || status !== 401) failure = {code, field};
    } finally { busy = false; ready = true; }
    // Buttons are disabled meanwhile, which takes the focus away from the one just used.
    await tick();
    if (document.activeElement === document.body && focused instanceof HTMLElement && focused.isConnected) focused.focus({preventScroll: true});
  }

  /** Nothing of one account may remain visible for the next. */
  function forgetContracts() {
    close();
    overview = null; costs = null; period = null; agendaMonth = null; calendarKey = '';
    filters = noFilters();
  }
  function forget() { forgetContracts(); account = null; view = 'contracts'; owner.set(''); }
  async function recover() {
    try { await enter(); } catch { forget(); }
  }

  async function refresh() {
    if (!stocks.length) { overview = null; return; }
    overview = await api<Overview>('contracts');
    await loadView();
  }
  /** Data that only one view needs. */
  async function loadView() {
    // The last reminder run may be newer than the sign-in.
    if (view === 'account') account = await api<SignedIn>('account');
    if (view === 'statistics') await loadCosts();
    if (view === 'agenda' && overview?.agendaLayout === 'calendar') await loadMonth();
  }
  async function enter() {
    const signedIn = await api<SignedIn>('account');
    forget();
    account = signedIn;
    owner.set(stocks[0]?.id ?? '');
    showDesign(account.design);
    await refresh();
  }
  function showStock(id: string) {
    return run(async () => {
      forgetContracts();
      owner.set(id);
      await refresh();
    });
  }
  /** Reads the key of an invitation or reset link and removes it from the address bar and the history. */
  async function openLink() {
    const found = readLink(window.location.hash);
    if (!found) return;
    window.history.replaceState(null, '', window.location.pathname + window.location.search);
    await run(async () => {
      link = null;
      link = {...await api<OpenedLink>('link', 'POST', {key: found.key}), key: found.key};
    });
  }
  function redeem(data: Registration, repeated: string) {
    if (data.password !== repeated) { failure = {code: 'account.mismatch', field: ''}; return; }
    return run(async () => {
      await api('redeem', 'POST', {key: link?.key, ...data});
      ready = false;
      link = null;
      forget();
      await enter();
    });
  }
  /** The sign-in page has no account, so it uses the design of the installation. */
  async function showDefaultDesign() {
    try {
      const {design} = await api<{design: string}>('design');
      if (!account) showDesign(design);
    } catch { /* The page works in any design. */ }
  }
  async function load(id: string) {
    const loaded = await api<Contract>('contracts/' + id);
    close();
    contract = loaded;
  }
  function close() { contract = null; form = null; terms = null; payment = null; }
  function open(id: string) { return run(() => load(id)); }
  function mayLeave() {
    return !unsaved.length || window.confirm(fill($text.confirmLeave, {names: unsaved.map(kind => $text.labelKinds[kind]).join(', ')}));
  }
  function show(next: typeof view) {
    if (next === view || mayLeave()) return go(next);
  }
  function go(next: typeof view) {
    close();
    failure = null;
    saved = false;
    // The address is shown only once, right after it was created.
    calendarKey = '';
    view = next;
    if (next === 'account' || next === 'statistics' || next === 'agenda') return run(loadView);
  }
  /** Keeps the previous period if the new one is rejected. */
  async function loadCosts(next = period) {
    if (!overview) return;
    const wanted = next ?? choose('next', overview.today.slice(0, 7));
    costs = await api<Costs>(`statistics/${wanted.from}/${wanted.to}`);
    period = wanted;
  }
  async function loadMonth(month = agendaMonth?.month ?? overview?.today.slice(0, 7)) {
    agendaMonth = await api<AgendaMonth>(`agenda/${month}`);
  }
  function invalid(field: string) { failure = {code: 'contract.invalid', field}; }

  /** Sends a change of the opened contract and shows the stored result. */
  function change(method: string, path: string, body: object = {}) {
    return run(async () => {
      if (!contract) return;
      const {id, revision} = contract;
      await api(`contracts/${id}${path}`, method, {...body, revision});
      await refresh();
      const stored = await api<Contract>('contracts/' + id);
      // Whoever left the contract meanwhile stays where they are.
      if (contract?.id === id) { close(); contract = stored; }
    });
  }
  function login(credentials: Credentials) {
    return run(async () => { await api('login', 'POST', credentials); await enter(); });
  }
  function saveAccount(fields: AccountChange, repeated: string) {
    if (fields.newPassword !== repeated) { saved = false; failure = {code: 'account.mismatch', field: ''}; return; }
    return run(async () => {
      await api('account', 'PUT', fields);
      account = await api<SignedIn>('account');
      saved = true;
    });
  }
  /** An empty `from` creates the entry. */
  async function saveLabel(kind: FilterKey, from: string, to: string, look: Profile | EntryIcon | Logo | null) {
    let done = false;
    await run(async () => {
      // The appearance moves along with the name, so a failed request can simply be repeated.
      if (look) await api('icon' in look ? 'icons' : 'color' in look ? 'profiles' : 'logos', 'PUT', look);
      if (!from) await api('labels', 'POST', {kind, name: to});
      else if (to !== from) await api('labels', 'PUT', {kind, from, to});
      // A filter for the old name would hide every contract.
      if (from) filters = replaceFilter(filters, kind, from, to);
      await refresh();
      done = true;
    });
    return done;
  }
  function removeLabel(kind: FilterKey, name: string) {
    return run(async () => {
      // The number of contracts must be current before anyone confirms.
      await refresh();
      const count = overview?.labels.find(l => l.kind === kind && l.name === name)?.contracts ?? 0;
      const limited = kind === 'category' && overview?.budgets.some(b => b.category === name);
      const question = (count ? fill($text.confirmDeleteUsed, {name, uses: usesLabel(count, $locale)}) : fill($text.confirmDelete, {name}))
        + (limited ? ' ' + $text.confirmDeleteBudget : '');
      if (!window.confirm(question)) return;
      await api('labels', 'DELETE', {kind, name});
      filters = replaceFilter(filters, kind, name, '');
      await refresh();
    });
  }
  async function saveBudget(budget: Budget) {
    let done = false;
    await run(async () => { await api('budgets', 'PUT', budget); await refresh(); done = true; });
    return done;
  }
  function removeBudget({category, currency}: Budget) {
    if (!window.confirm(fill($text.confirmBudget, {name: `${category || $text.allContracts}, ${currency}`}))) return;
    return run(async () => { await api('budgets', 'DELETE', {category, currency}); await refresh(); });
  }
  function createCalendar() {
    if (account?.calendar && !window.confirm($text.confirmCalendarRenew)) return;
    return run(async () => {
      const {key} = await api<{key: string}>('calendar', 'POST');
      calendarKey = key;
      if (account) account.calendar = true;
    });
  }
  function revokeCalendar() {
    if (!window.confirm($text.confirmCalendarRevoke)) return;
    return run(async () => {
      await api('calendar', 'DELETE');
      calendarKey = '';
      if (account) account.calendar = false;
    });
  }
  function saveLayout(layout: Layout) {
    return run(async () => {
      await api('preferences', 'PUT', {layout});
      if (overview) overview.layout = layout;
    });
  }
  function saveAgendaLayout(agendaLayout: AgendaLayout) {
    return run(async () => {
      await api('preferences', 'PUT', {agendaLayout});
      if (overview) overview.agendaLayout = agendaLayout;
      await loadView();
    });
  }
  function saveCurrency(currency: string) {
    return run(async () => {
      await api('preferences', 'PUT', {currency});
      if (overview) overview.currency = currency;
    });
  }
  function saveSender(sender: string) {
    if (sender === overview?.sender) return;
    return run(async () => {
      await api('preferences', 'PUT', {sender});
      if (overview) overview.sender = sender;
    });
  }
  function saveReminders({id}: Stock, reminders: boolean) {
    return run(async () => {
      // Also after an error, so the switch shows what is stored.
      try { await api('reminders', 'PUT', {owner: id, reminders}); } finally { account = await api<SignedIn>('account'); }
    });
  }
  async function saveChannel(channel: Channel) {
    let done = false;
    await run(async () => {
      await api('channel', 'PUT', channel);
      if (account) account.channel = channel;
      done = true;
    });
    return done;
  }
  function saveDesign(design: string) {
    return run(async () => {
      await api('preferences', 'PUT', {design});
      showDesign(design);
    });
  }
  function logout() {
    if (!mayLeave()) return;
    return run(async () => { await api('logout', 'POST'); forget(); });
  }
  function reload() {
    return run(async () => { await refresh(); if (contract) await load(contract.id); });
  }

  function newContract() {
    if (!overview || !mayLeave()) return;
    void go('contracts');
    form = emptyContract(overview.today);
  }
  function clone() {
    if (!contract || !overview) return;
    const draft = cloneDraft($state.snapshot(contract), overview.today, $text.copySuffix, $locale);
    close();
    form = draft;
  }
  function saveContract() {
    if (!form) return;
    const fields = contractPayload($state.snapshot(form));
    if (contract) return change('PUT', '', fields);
    const initial = termsPayload($state.snapshot(form.terms));
    if (!initial) return invalid('minor');
    return run(async () => {
      const {id} = await api<{id: string}>('contracts', 'POST', {...fields, ...initial});
      await refresh();
      await load(id);
    });
  }
  function remove() {
    if (!contract || !window.confirm(fill($text.confirmRemove, {name: contract.name}))) return;
    const {id, revision} = contract;
    return run(async () => { await api('contracts/' + id, 'DELETE', {revision}); close(); await refresh(); });
  }

  /** The current terms and everything else but the days become the template. */
  function saveTemplate() {
    if (!contract || !overview) return;
    const {name} = contract;
    const draft = {...cloneDraft($state.snapshot(contract), overview.today, '', $locale), name};
    if (overview.templates.some(t => t.name === name) && !window.confirm(fill($text.confirmTemplate, {name}))) return;
    return run(async () => {
      await api('templates', 'PUT', {...contractPayload(draft), ...termsPayload(draft.terms)});
      await refresh();
      saved = true;
    });
  }
  function removeTemplate(name: string) {
    if (!window.confirm(fill($text.confirmDelete, {name}))) return;
    return run(async () => { await api('templates', 'DELETE', {name}); await refresh(); });
  }

  function editTerms(existing: Terms | null) {
    if (!contract || !overview) return;
    payment = null;
    terms = existing ? termsDraft($state.snapshot(existing), $locale) : changeDraft($state.snapshot(contract), overview.today);
  }
  function saveTerms() {
    if (!terms) return;
    const payload = termsPayload($state.snapshot(terms));
    return payload ? change(terms.correction ? 'PUT' : 'POST', '/terms', payload) : invalid('minor');
  }
  function withdrawTerms(from: string) {
    if (window.confirm(fill($text.confirmWithdraw, {date: dateLabel(from, $locale)}))) return change('DELETE', '/terms', {from});
  }

  function editPayment(source: OpenPayment | Payment) {
    const {due, minor, currency, coveredUntil} = source;
    const recorded = 'status' in source ? source : null;
    terms = null;
    payment = {due, currency, coveredUntil, amount: amountText(minor, currency, $locale), paidOn: recorded?.paidOn ?? due, note: recorded?.note ?? ''};
  }
  function savePayment(status: 'paid' | 'skipped') {
    if (!payment) return;
    const {amount, ...rest} = $state.snapshot(payment);
    const minor = parseAmount(amount, rest.currency);
    return minor === null ? invalid('minor') : change('PUT', '/payments', {...rest, minor, status});
  }
  function reopenPayment(due: string) {
    if (window.confirm(fill($text.confirmReopen, {date: dateLabel(due, $locale)}))) return change('DELETE', '/payments', {due});
  }
  function quickPaid(card: Card, due: string) {
    return run(async () => {
      await api(`contracts/${card.id}/payments`, 'PUT', {due, revision: card.revision});
      await refresh();
    });
  }
  onMount(() => { void run(enter, true).then(openLink); });
  $effect(() => { if (ready && !account) void showDefaultDesign(); });
</script>

<svelte:window onhashchange={openLink} onbeforeunload={(event) => { if (unsaved.length) event.preventDefault(); }} />
<header class="container masthead">
  <h1>SubsMan</h1>
  <div class="settings">
    <select aria-label={$text.language} value={$locale} onchange={(e) => selectLanguage(e.currentTarget.value)}>
      <option value="de">Deutsch</option><option value="en">English</option>
    </select>
    <div class="switch" role="group" aria-label={$text.theme}>
      {#each themes as value}
        <button type="button" class="outline" aria-pressed={$theme === value} aria-label={$text.themes[value]} title={$text.themes[value]} onclick={() => selectTheme(value)}><Symbol name={value} /></button>
      {/each}
    </div>
  </div>
  {#if account && !link}<AccountMenu {account} {busy} onShow={show} onLogout={logout} />{/if}
</header>
<main class="container">
  {#if account && !link}
    <nav class="tabs" aria-label={$text.views}>
      {#each views as key}
        <button type="button" class="outline" aria-current={view === key ? 'page' : undefined} disabled={busy} onclick={() => show(key)}>{$text[key]}</button>
      {/each}
      {#if showsContracts && (stocks.length > 1 || !$editable)}<div class="stock">
        {#if stocks.length > 1}<label>{$text.contractsOf} <select disabled={busy} value={$owner} onchange={(e) => showStock(e.currentTarget.value)}>
          {#each stocks as {id, name} (id)}<option value={id}>{name}</option>{/each}</select></label>
        {:else}<span>{$text.contractsOf} <strong>{stocks[0]?.name}</strong></span>{/if}
        {#if !$editable}<small>{$text.readOnly}</small>{/if}
      </div>{/if}
      {#if $editable && overview}<button type="button" disabled={busy} aria-label={$text.create} title={$text.create} onclick={newContract}><Symbol name="add" /></button>{/if}
    </nav>
  {/if}
  {#snippet alert()}{#if failure}
    <p role="alert">{errorMessage(failure.code, $locale)}
      {#if failure.field}<strong>{$text.fields[failure.field] ?? failure.field}</strong>{/if}
      {#if ['contract.stale', 'label.missing'].includes(failure.code)}<button class="text" type="button" onclick={reload}>{$text.reload}</button>{/if}</p>
  {/if}{/snippet}
  {#if !form}{@render alert()}{/if}
  <div class={{narrow: !listing}}>
  {#if !ready}
    <p aria-busy="true">{$text.loading}</p>
  {:else if link}
    {#key link}<RedeemForm {link} {busy} onRedeem={redeem} onCancel={() => { link = null; failure = null; }} />{/key}
  {:else if !account}
    <LoginForm {busy} onLogin={login} />
  {:else if view === 'account'}
    <AccountForm {account} {busy} {saved} onSave={saveAccount} />
    <ReminderPanel {account} {busy} onToggle={saveReminders} onChannel={saveChannel} />
    <DesignPicker {busy} onSelect={saveDesign} />
  {:else if view === 'shares'}
    <ShareManager {busy} {run} />
  {:else if view === 'users'}
    <UserManager {account} {busy} {run} />
  {:else if !overview}
    {#if busy}<p aria-busy="true">{$text.loading}</p>
    {:else}
      {#if !stocks.length}<p>{fill($text.noShares, {name: account.username || account.email})}</p>{/if}
      <button type="button" onclick={() => run(enter)}>{$text.reload}</button>
    {/if}
  {:else if contract}
    <ContractSummary {contract} profiles={overview.profiles} icons={overview.icons} logos={overview.logos} today={overview.today} {busy} {saved} onClose={close} onClone={clone} onTemplate={saveTemplate} onRemove={remove}
      onEdit={() => { if (contract) form = editDraft($state.snapshot(contract)); }}
      onSuspend={() => change('POST', contract?.suspendedOn ? '/resume' : '/suspend')} />
    {#if $editable}{#key contract.revision}
      <CancellationPanel {contract} today={overview.today} sender={overview.sender} {busy} onSender={saveSender}
        onSave={(fields) => change('PUT', '/cancellation', fields)} onWithdraw={() => change('DELETE', '/cancellation')} />
    {/key}{/if}
    <TermsHistory {contract} today={overview.today} {busy} providers={namesOf(overview.labels, 'provider')} bind:draft={terms}
      onEdit={editTerms} onWithdraw={withdrawTerms} onSave={saveTerms} onCancel={() => { terms = null; }} />
    <PaymentHistory {contract} {busy} bind:draft={payment}
      onEdit={editPayment} onReopen={reopenPayment} onSave={savePayment} onCancel={() => { payment = null; }} />
  {:else if view === 'labels'}
    <LabelManager {overview} {busy} onSave={saveLabel} onRemove={removeLabel} onUnsaved={(kinds) => { unsaved = kinds; }} onProblem={(code) => { failure = {code, field: ''}; }} />
    <TemplateList templates={overview.templates} {busy} onRemove={removeTemplate} />
  {:else if view === 'agenda'}
    <Agenda {overview} month={agendaMonth} {busy} onOpen={open} onPaid={quickPaid} onLayout={saveAgendaLayout} onMonth={(month) => run(() => loadMonth(month))}>
      <CalendarAccess active={account.calendar} {calendarKey} {busy} onCreate={createCalendar} onRevoke={revokeCalendar} />
    </Agenda>
  {:else if view === 'statistics'}
    <Statistics {overview} {costs} period={period ?? choose('next', overview.today.slice(0, 7))} {busy} onOpen={open} onPeriod={(next) => run(() => loadCosts(next))} onSaveBudget={saveBudget} onRemoveBudget={removeBudget} onInvalid={invalid} onCurrency={saveCurrency} />
  {:else}
    <ContractList {overview} {busy} bind:filters bind:sorting bind:descending onOpen={open} onPaid={quickPaid} onLayout={saveLayout} onCurrency={saveCurrency} />
  {/if}
  </div>
  {#if overview && form}
    <ContractForm bind:draft={form} labels={overview.labels} templates={overview.templates} editing={!!contract} {busy} {alert} onSave={saveContract} onCancel={() => { form = null; failure = null; }} />
  {/if}
</main>
