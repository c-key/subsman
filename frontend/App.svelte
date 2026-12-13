<script>
  import {onMount} from 'svelte';
  let overview = $state(null), contract = $state(null), form = $state(null), terms = $state(null);
  let email = $state(''), password = $state(''), error = $state(''), busy = $state(false), ready = $state(false);
  const api = async (route, method='GET', body) => {
    const response = await fetch(`./api.php?route=${encodeURIComponent(route)}`, method === 'GET' ? {} : {method,headers:{'Content-Type':'application/json','X-Vertragsplaner':'1'},body:JSON.stringify(body ?? {})});
    const data = await response.json();
    if (!response.ok) throw Object.assign(new Error(data.error ?? 'Anfrage fehlgeschlagen.'),{status:response.status});
    return data;
  };
  async function run(task, initial=false) {
    busy=true; error='';
    try { await task(); } catch(e) { if(e.status===401) {overview=null;close();} if(!initial || e.status!==401) error=e.message; }
    finally { busy=false;ready=true; }
  }
  const refresh = async () => { overview = await api('contracts'); };
  const load = async id => { contract = await api('contracts/'+id); form=null;terms=null; };
  function close(){contract=null;form=null;terms=null;}
  function newContract(){ close(); form={name:'',start:overview.today,minor:0,currency:'EUR',tier:'',description:'',leadDays:14}; }
  function newTerms(t){ terms=t ? {...t, correction:true} : {from:overview.today,minor:0,currency:'EUR',tier:'',description:'',decision:''}; }
  function save(){ return run(async()=>{ const id=contract ? contract.id : (await api('contracts','POST',form)).id; if(contract) await api('contracts/'+id,'PUT',form); await refresh(); await load(id); }); }
  function saveTerms(){ return run(async()=>{const id=contract.id;await api('contracts/'+id+'/terms',terms.correction?'PUT':'POST',{...terms,revision:contract.revision});await refresh();await load(id);}); }
  function withdrawTerms(from) {
    if (!window.confirm(`Geplante Tarifänderung ab ${from} zurückziehen?`)) return;
    return run(async()=>{
      const id=contract.id;
      await api('contracts/'+id+'/terms','DELETE',{from,revision:contract.revision});
      await refresh();
      await load(id);
    });
  }
  const formatPrice = (minor,currency) => {const fmt=new Intl.NumberFormat('de-DE',{style:'currency',currency});return fmt.format(minor/10**fmt.resolvedOptions().maximumFractionDigits);};
  onMount(()=>{void run(refresh,true);});
</script>
<main>
<h1>Vertragsplaner</h1>
{#if error}<p role="alert">{error}</p>{/if}
{#if !ready}<p>Lädt …</p>
{:else if !overview}
<form onsubmit={e=>{e.preventDefault();run(async()=>{await api('login','POST',{email,password});password='';await refresh();});}}>
<h2>Anmelden</h2><label>E-Mail <input type="email" autocomplete="username" required bind:value={email}></label>
<label>Passwort <input type="password" autocomplete="current-password" required bind:value={password}></label><button disabled={busy}>Anmelden</button>
</form>
{:else}
<nav><button disabled={busy} onclick={newContract}>Neuer Vertrag</button><a href="./api.php?route=export">SQLite exportieren</a><button disabled={busy} onclick={()=>run(async()=>{await api('logout','POST');overview=null;close();})}>Abmelden</button></nav>
{#if form}
<form onsubmit={e=>{e.preventDefault();save();}}>
<h2>{contract?'Vertrag bearbeiten':'Vertrag anlegen'}</h2>
<label>Name <input required maxlength="180" bind:value={form.name}></label>
<label>Beginn <input type="date" required disabled={!!contract} bind:value={form.start}></label>
<label>Erster erfasster Zahlungstermin <input type="date" bind:value={form.payment}></label>
<label>Zahlungsintervall in Monaten (leer: einmalig) <input type="number" min="1" max="60" bind:value={form.paymentMonths}></label>
<label>Kündigen bis <input type="date" bind:value={form.cancelBy}></label>
<label>Verlängerung am <input type="date" bind:value={form.renewal}></label>
<label>Vertragsende <input type="date" bind:value={form.ends}></label>
<label>Erinnerung: Tage vorher <input type="number" required min="0" max="365" bind:value={form.leadDays}></label>
{#if !contract}{@render termsFields(form,false)}{/if}
<button disabled={busy}>Speichern</button> <button type="button" disabled={busy} onclick={()=>{form=null;}}>Abbrechen</button>
</form>
{:else if contract}
<section><h2>{contract.name}</h2><p>Nächste Zahlung: {contract.nextPayment ?? '–'} · Kündigen bis: {contract.cancelBy ?? '–'}</p>
<button disabled={busy} onclick={()=>{terms=null;form={...contract};}}>Vertrag bearbeiten</button> <button disabled={busy} onclick={()=>newTerms(null)}>Tarifänderung erfassen</button> <button disabled={busy} onclick={close}>Schließen</button>
<h3>Konditionen</h3><ul>{#each contract.terms as t (t.from)}<li><strong>{t.from > overview.today ? 'Geplant ab ' : 'Ab '}{t.from}:</strong> {formatPrice(t.minor,t.currency)} {t.tier}<br>{t.description}{#if t.decision}<br>Entscheidung bis: {t.decision}{/if} <button disabled={busy} onclick={()=>newTerms(t)}>Korrigieren</button>{#if t.from > overview.today && t.from !== contract.start} <button type="button" disabled={busy} onclick={()=>withdrawTerms(t.from)}>Zurückziehen</button>{/if}</li>{/each}</ul>
{#if terms}<form onsubmit={e=>{e.preventDefault();saveTerms();}}><h3>{terms.correction?'Konditionen korrigieren':'Tarifänderung'}</h3>
<label>Wirksam ab <input type="date" required disabled={terms.correction} bind:value={terms.from}></label>
<label>Entscheidung bis <input type="date" bind:value={terms.decision}></label>
{@render termsFields(terms,true)}
<button disabled={busy}>Speichern</button> <button type="button" disabled={busy} onclick={()=>{terms=null;}}>Abbrechen</button></form>{/if}</section>
{/if}
<section><h2>Als Nächstes</h2><ul>{#each overview.upcoming as event (event.key)}<li><time>{event.date}</time> · {event.kind}: <button class="text" disabled={busy} onclick={()=>run(()=>load(event.id))}>{event.name}</button></li>{:else}<li>Keine nächsten Termine.</li>{/each}</ul></section>
<section><h2>Verträge</h2><ul>{#each overview.contracts as item (item.id)}<li><button class="text" disabled={busy} onclick={()=>run(()=>load(item.id))}>{item.name}</button> · {item.minor == null ? 'Kein aktueller Preis' : formatPrice(item.minor,item.currency)}{#if item.ends && item.ends<overview.today} · Beendet{/if}</li>{:else}<li>Noch keine Verträge.</li>{/each}</ul></section>
{/if}
</main>
{#snippet termsFields(data, change)}
<label>Betrag in kleinster Währungseinheit (z. B. 999 für 9,99 EUR) <input type="number" required min="0" max="999999999" bind:value={data.minor}></label>
<label>Währung <input required pattern="[A-Z]{3}" maxlength="3" bind:value={data.currency}></label>
<label>Tarif <input maxlength="160" bind:value={data.tier}></label>
<label>{change?'Leistungsänderung':'Leistung'} <textarea maxlength="4000" bind:value={data.description}></textarea></label>
{/snippet}
<style>
:global(body){margin:0;background:#f2f6fa;color:#17233a;font:1rem/1.5 system-ui,sans-serif}main{max-width:60rem;margin:auto;padding:1rem}form,section{background:white;border:1px solid #d8e3ee;border-radius:.75rem;padding:1rem;margin:1rem 0}form{max-width:40rem}nav{display:flex;align-items:center;gap:1rem;flex-wrap:wrap}label{display:block;margin:.65rem 0}input,textarea{display:block;width:100%;box-sizing:border-box;font:inherit;padding:.45rem;border:1px solid #8091a6;border-radius:.25rem}button{font:inherit;padding:.35rem .7rem;cursor:pointer}button.text{background:none;border:0;padding:0;color:#154893;text-decoration:underline}a{color:#154893}li{margin:.5rem 0;overflow-wrap:anywhere}[role=alert]{padding:.75rem;background:#ffe4e4}
</style>
