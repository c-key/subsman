<?php
declare(strict_types=1);
namespace SubsMan\Application\Template;

use SubsMan\Application\Label\LabelKind;
use SubsMan\Application\Query\ContractViews;
use SubsMan\Domain\ContractDetails;
use SubsMan\Domain\ValueObject\Terms;

/** Prepared values for new contracts. It is not a contract, so it never counts in sums or dates. */
final readonly class Template
{
    /** @param array<string, mixed> $fields named like the fields of a contract */
    public function __construct(public string $name, public array $fields) {}

    /** Takes everything but the days, which belong to the single contract. */
    public static function of(ContractDetails $details, Terms $terms): self
    {
        return new self($details->name, [
            'paymentEvery' => ContractViews::cycle($details->billing?->cycle),
            'renewalEvery' => ContractViews::cycle($details->renewal->term), 'notice' => ContractViews::cycle($details->renewal->notice),
            'leadDays' => $details->leadDays->days, 'reminders' => $details->reminders, 'tracking' => $details->tracking->value,
            ...get_object_vars($details->labels),
            'provider' => $terms->provider, 'tier' => $terms->tier, 'description' => $terms->description,
            'minor' => $terms->price->minor, 'currency' => $terms->price->currency,
        ]);
    }

    /** Follows a renamed entry, an empty target clears it. */
    public function withLabel(LabelKind $kind, string $from, string $to): self
    {
        $fields = $this->fields;
        if ($kind === LabelKind::Tag) {
            $tags = array_map(static fn(string $tag): string => $tag === $from ? $to : $tag, (array)$fields['tags']);
            $fields['tags'] = array_values(array_unique(array_filter($tags, static fn(string $tag): bool => $tag !== '')));
        } elseif ($fields[$kind->value] === $from) { $fields[$kind->value] = $to; }
        return new self($this->name, $fields);
    }
}
