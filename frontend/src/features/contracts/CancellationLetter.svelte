<script lang="ts">
  import {tick, untrack} from 'svelte';
  import type {Contract} from '../../lib/api/types';
  import {dateLabel, fill, locale, text} from '../../lib/i18n';
  import {letterFor} from './letter';

  interface Props {contract: Contract; today: string; sender: string; busy: boolean; onSender: (sender: string) => void | Promise<void>; onClose: () => void}
  let {contract, today, sender, busy, onSender, onClose}: Props = $props();
  let letter = $state(untrack(() => ({...letterFor(contract, today, $text, day => dateLabel(day, $locale)), sender, reference: ''})));

  async function print() {
    await onSender(letter.sender.trim());
    await tick();
    window.print();
  }
</script>
<form class="inset" onsubmit={(event) => { event.preventDefault(); void print(); }}>
  <h4>{$text.letter}</h4>
  <p><small>{$text.letterHint}</small></p>
  <div class="grid">
    <label>{$text.fields.sender} <textarea rows="4" required maxlength="500" autocomplete="street-address" bind:value={letter.sender}></textarea></label>
    <label>{$text.fields.recipient} <textarea rows="4" required maxlength="500" bind:value={letter.recipient}></textarea></label>
  </div>
  <label>{$text.fields.reference} <input maxlength="80" autocomplete="off" bind:value={letter.reference}></label>
  <label>{$text.fields.subject} <input required maxlength="250" bind:value={letter.subject}></label>
  <label>{$text.fields.letterText} <textarea rows="9" required maxlength="4000" bind:value={letter.body}></textarea></label>
  <div class="actions">
    <button disabled={busy}>{$text.print}</button>
    <button class="secondary outline" type="button" onclick={onClose}>{$text.cancel}</button>
  </div>
</form>
<!-- Only visible on paper, everything else is hidden there. -->
<article class="letter">
  <p>{letter.sender}</p>
  <p>{letter.recipient}</p>
  <p class="date">{dateLabel(today, $locale)}</p>
  <p><strong>{letter.subject}</strong>{#if letter.reference.trim()}<br>{fill($text.letterReference, {reference: letter.reference.trim()})}{/if}</p>
  <p>{letter.body}</p>
  <p class="signature">{letter.sender.trim().split('\n')[0]}</p>
</article>
