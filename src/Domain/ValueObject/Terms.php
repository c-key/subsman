<?php
declare(strict_types=1);
namespace Vertragsplaner\Domain\ValueObject;

final readonly class Terms
{
    public function __construct(public Day $from, public Money $price, public string $tier, public string $description, public ?Day $decision = null)
    {
        if (strlen($tier) > 160 || strlen($description) > 4000 || ($decision && $decision->value > $from->value)) {
            throw new \InvalidArgumentException('Tariftext zu lang oder Entscheidungsfrist nach Wirksamkeit.');
        }
    }
}
