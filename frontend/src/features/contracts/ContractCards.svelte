<script lang="ts">
  import type {Card, EntryIcon as Icon, Logo, Profile} from '../../lib/api/types';
  import {editable} from '../../lib/access';
  import {cycleLabel, dateLabel, fill, locale, text} from '../../lib/i18n';
  import {formatPrice} from '../../lib/money';
  import EntryIcon from '../../lib/components/EntryIcon.svelte';
  import ProfileBadge from '../../lib/components/ProfileBadge.svelte';
  import ProviderLogo from '../../lib/components/ProviderLogo.svelte';
  import TagList from '../../lib/components/TagList.svelte';
  import StateMark from '../../lib/components/StateMark.svelte';
  import {iconKinds, planOf} from './list';

  interface Props {cards: Card[]; profiles: Profile[]; icons: Icon[]; logos: Logo[]; busy: boolean; onOpen: (id: string) => void; onPaid: (card: Card, due: string) => void}
  let {cards, profiles, icons, logos, busy, onOpen, onPaid}: Props = $props();
</script>
<ul class="cards">
  {#each cards as card (card.id)}
    <li class={['tinted', {resting: card.state === 'suspended', muted: card.state === 'upcoming' || card.state === 'ended'}]} style:--tint={card.color}>
      <div class="heading">
        <h3><button class="text cover" type="button" disabled={busy} onclick={() => onOpen(card.id)}>{card.name}</button></h3>
        <strong>{card.minor !== null && card.currency ? formatPrice(card.minor, card.currency, $locale) : '–'}</strong>
      </div>
      <div class="heading"><span class="provider"><ProviderLogo name={card.provider} {logos} />{planOf(card)}</span>
        {#if card.minor !== null}<small>{cycleLabel(card.paymentEvery, $locale)}</small>{/if}</div>
      {#if card.category || card.paymentMethod}
        <div class="entries">{#each iconKinds as kind}{#if card[kind]}<span class="entry"><EntryIcon {kind} name={card[kind]} {icons} />{card[kind]}</span>{/if}{/each}</div>
      {/if}
      {#if card.profile}<div><ProfileBadge name={card.profile} {profiles} /></div>{/if}
      <TagList tags={card.tags} />
      <small>
        <StateMark state={card.state} cancellation={card.cancellation} />
        {#if card.nextPayment}{$text.nextPayment}: {dateLabel(card.nextPayment, $locale)}{/if}
        {#if card.nextDeadline}<br>{$text.nextDeadline}: {dateLabel(card.nextDeadline, $locale)}{/if}
      </small>
      {#if card.open.length}
        <div class="heading open">
          <mark>{fill($text.openCount, {count: card.open.length})}: {dateLabel(card.open[0].due, $locale)}</mark>
          {#if $editable}<button class="positive" type="button" disabled={busy} aria-label="{$text.markPaid}: {card.name}, {dateLabel(card.open[0].due, $locale)}"
            onclick={() => onPaid(card, card.open[0].due)}>{$text.paid}</button>{/if}
        </div>
      {/if}
    </li>
  {/each}
</ul>
