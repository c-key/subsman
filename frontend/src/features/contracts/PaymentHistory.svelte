<script lang="ts">
  import type {Contract, OpenPayment, Payment} from '../../lib/api/types';
  import {editable} from '../../lib/access';
  import {dateLabel, fill, locale, text} from '../../lib/i18n';
  import {formatPrice} from '../../lib/money';
  import type {PaymentDraft} from './drafts';

  interface Props {
    contract: Contract; busy: boolean; draft: PaymentDraft | null;
    onEdit: (payment: OpenPayment | Payment) => void; onReopen: (due: string) => void;
    onSave: (status: 'paid' | 'skipped') => void; onCancel: () => void;
  }
  let {contract, busy, draft = $bindable(), onEdit, onReopen, onSave, onCancel}: Props = $props();

  const period = (p: OpenPayment) =>
    p.coveredUntil ? `${dateLabel(p.due, $locale)} – ${dateLabel(p.coveredUntil, $locale)}` : dateLabel(p.due, $locale);
</script>
<section class="panel" aria-labelledby="payments-title">
  <h3 id="payments-title">{$text.history}</h3>
  {#if draft}
    <form class="inset" onsubmit={(event) => { event.preventDefault(); onSave('paid'); }}>
      <h4>{fill($text.recordTitle, {date: dateLabel(draft.due, $locale)})}</h4>
      <div class="grid">
        <label>{$text.fields.minor} ({draft.currency}) <input required inputmode="decimal" autocomplete="off" bind:value={draft.amount}></label>
        <label>{$text.fields.paidOn} <input type="date" bind:value={draft.paidOn}></label>
        <label>{$text.fields.coveredUntil} <input type="date" min={draft.due} bind:value={draft.coveredUntil}></label>
      </div>
      <label>{$text.fields.note} <input maxlength="500" bind:value={draft.note}></label>
      <div class="actions">
        <button class="positive" disabled={busy}>{$text.markPaid}</button>
        <button class="outline" type="button" disabled={busy} onclick={() => onSave('skipped')}>{$text.markSkipped}</button>
        <button class="secondary outline" type="button" disabled={busy} onclick={onCancel}>{$text.cancel}</button>
      </div>
    </form>
  {/if}
  {#if contract.open.length || contract.payments.length}
    <table class="stacked">
      <thead><tr>
        <th scope="col">{$text.period}</th><th scope="col">{$text.fields.minor}</th><th scope="col">{$text.fields.status}</th>{#if $editable}<th scope="col">{$text.actions}</th>{/if}
      </tr></thead>
      <tbody>
        {#each contract.open as payment (payment.due)}
          <tr class="overdue">
            <td data-label={$text.period}>{period(payment)}</td>
            <td data-label={$text.fields.minor}>{formatPrice(payment.minor, payment.currency, $locale)} <small>{payment.tier}</small></td>
            <td data-label={$text.fields.status}><mark>{$text.openState}</mark></td>
            {#if $editable}<td data-label={$text.actions}><button class="text" type="button" disabled={busy} onclick={() => onEdit(payment)}>{$text.markPaid}</button></td>{/if}
          </tr>
        {/each}
        {#each contract.payments as payment (payment.due)}
          <tr>
            <td data-label={$text.period}>{period(payment)}</td>
            <td data-label={$text.fields.minor}>{formatPrice(payment.minor, payment.currency, $locale)} <small>{payment.tier}</small></td>
            <td data-label={$text.fields.status}>
              {#if payment.status === 'skipped'}{$text.skipped}{:else}{$text.paid} {dateLabel(payment.paidOn, $locale)}{/if}
              {#if payment.automatic}<small>{$text.automatic}</small>{/if}
              {#if payment.note}<small>{payment.note}</small>{/if}
            </td>
            {#if $editable}<td data-label={$text.actions}>
              <button class="text" type="button" disabled={busy} onclick={() => onEdit(payment)}>{$text.adjust}</button>
              {#if !payment.automatic}<button class="text" type="button" disabled={busy} onclick={() => onReopen(payment.due)}>{$text.reopen}</button>{/if}
            </td>{/if}
          </tr>
        {/each}
      </tbody>
    </table>
  {:else}<p>{$text.noHistory}</p>{/if}
</section>
