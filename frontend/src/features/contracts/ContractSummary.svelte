<script lang="ts">
  import type {Contract, EntryIcon as Icon, Logo, Profile} from '../../lib/api/types';
  import {editable} from '../../lib/access';
  import {cycleLabel, dateLabel, locale, spanLabel, text} from '../../lib/i18n';
  import {focusHeading} from '../../lib/focus';
  import {currentTerms} from './drafts';

  import EntryIcon from '../../lib/components/EntryIcon.svelte';
  import ProfileBadge from '../../lib/components/ProfileBadge.svelte';
  import ProviderLogo from '../../lib/components/ProviderLogo.svelte';
  import TagList from '../../lib/components/TagList.svelte';
  import StateMark from '../../lib/components/StateMark.svelte';

  interface Props {
    contract: Contract; profiles: Profile[]; icons: Icon[]; logos: Logo[]; today: string; busy: boolean; /** The template was just stored. */ saved: boolean;
    onClose: () => void; onEdit: () => void; onClone: () => void; onSuspend: () => void; onTemplate: () => void; onRemove: () => void;
  }
  let {contract, profiles, icons, logos, today, busy, saved, onClose, onEdit, onClone, onSuspend, onTemplate, onRemove}: Props = $props();
  const provider = $derived(currentTerms(contract, today).provider);
  const facts = $derived([
    [$text.nextPayment, contract.nextPayment && `${dateLabel(contract.nextPayment, $locale)}`],
    [$text.nextDeadline, contract.nextDeadline && dateLabel(contract.nextDeadline, $locale)],
    [$text.nextRenewal, contract.nextRenewal && dateLabel(contract.nextRenewal, $locale)],
    [$text.fields.renewalEvery, contract.renewalEvery && spanLabel(contract.renewalEvery, $locale)],
    [$text.fields.notice, contract.notice && spanLabel(contract.notice, $locale)],
    [$text.fields.start, dateLabel(contract.start, $locale)],
    [$text.fields.ends, contract.ends && dateLabel(contract.ends, $locale)],
    [$text.fields.sentOn, contract.cancellation && dateLabel(contract.cancellation.sentOn, $locale)],
    [$text.fields.confirmedOn, contract.cancellation && (contract.cancellation.confirmedOn ? dateLabel(contract.cancellation.confirmedOn, $locale) : $text.notConfirmed)],
    [$text.fields.paymentEvery, contract.payment && cycleLabel(contract.terms.at(-1)?.every ?? null, $locale)],
    [$text.fields.tracking, $text.tracking[contract.tracking]],
    [$text.reminder, contract.reminders ? `${contract.leadDays.join(', ')} ${$text.fields.leadDays}` : '–'],
  ].filter(([, value]) => value));
</script>
<section class="panel tinted" style:--tint={contract.color}>
  <button class="text" type="button" onclick={onClose}>← {$text.back}</button>
  <h2 {@attach focusHeading}>{contract.name} <StateMark state={contract.state} /></h2>
  <dl class="facts">
    {#each facts as [label, value] (label)}<div><dt>{label}</dt><dd>{value}</dd></div>{/each}
    {#if provider}<div><dt>{$text.fields.provider}</dt><dd class="entry"><ProviderLogo name={provider} {logos} />{provider}</dd></div>{/if}
    {#each ['category', 'paymentMethod'] as const as kind}
      {#if contract[kind]}<div><dt>{$text.fields[kind]}</dt><dd class="entry"><EntryIcon {kind} name={contract[kind]} {icons} />{contract[kind]}</dd></div>{/if}
    {/each}
    {#if contract.profile}<div><dt>{$text.fields.profile}</dt><dd><ProfileBadge name={contract.profile} {profiles} /></dd></div>{/if}
    {#if contract.tags.length}<div><dt>{$text.fields.tags}</dt><dd><TagList tags={contract.tags} /></dd></div>{/if}
  </dl>
  {#if contract.link}<p><a href={contract.link} target="_blank" rel="noopener noreferrer">{contract.link}</a></p>{/if}
  {#if contract.notes}<p class="prose">{contract.notes}</p>{/if}
  {#if $editable}<div class="actions">
    <button type="button" disabled={busy} onclick={onEdit}>{$text.edit}</button>
    <button class="outline" type="button" disabled={busy} onclick={onClone}>{$text.clone}</button>
    <button class="outline" type="button" disabled={busy} onclick={onTemplate}>{$text.saveTemplate}</button>
    {#if contract.state !== 'ended' || contract.suspendedOn}
      <button class="outline" type="button" disabled={busy} onclick={onSuspend}>{contract.suspendedOn ? $text.resume : $text.suspend}</button>
    {/if}
    <button class="outline danger" type="button" disabled={busy} onclick={onRemove}>{$text.remove}</button>
  </div>
  <p role="status">{saved ? $text.templateSaved : ''}</p>{/if}
</section>
