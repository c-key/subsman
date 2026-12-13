<?php
declare(strict_types=1);
namespace Vertragsplaner\Domain;

final readonly class Day implements \Stringable
{
    public function __construct(public string $value)
    {
        if (!preg_match('/\A([0-9]{4})-([0-9]{2})-([0-9]{2})\z/', $value, $m) || !checkdate((int)$m[2], (int)$m[3], (int)$m[1])) {
            throw new \InvalidArgumentException('Ungültiges Datum.');
        }
    }
    public function __toString(): string { return $this->value; }
    public function minus(int $days): self
    {
        return new self((new \DateTimeImmutable($this->value, new \DateTimeZone('UTC')))->modify("-$days days")->format('Y-m-d'));
    }
}

final readonly class Money
{
    public function __construct(public int $minor, public string $currency)
    {
        if ($minor < 0 || $minor > 999999999 || !preg_match('/\A[A-Z]{3}\z/', $currency)) {
            throw new \InvalidArgumentException('Ungültiger Betrag oder Währungscode.');
        }
    }
}

final readonly class Terms
{
    public function __construct(public Day $from, public Money $price, public string $tier, public string $description, public ?Day $decision = null)
    {
        if (strlen($tier) > 160 || strlen($description) > 4000 || ($decision && $decision->value > $from->value)) {
            throw new \InvalidArgumentException('Tariftext zu lang oder Entscheidungsfrist nach Wirksamkeit.');
        }
    }
}

final class Contract
{
    /** @var list<Terms> */
    private array $terms = [];
    public function __construct(public readonly string $id, public string $name, public readonly Day $start,
        public ?Day $payment, public ?int $paymentMonths, public ?Day $renewal, public ?Day $cancelBy,
        public ?Day $ends, public int $leadDays, public readonly int $revision = 0)
    {
        if (!preg_match('/\A[a-f0-9]{32}\z/', $id) || trim($name) === '' || strlen($name) > 180 || $leadDays < 0 || $leadDays > 365
            || ($paymentMonths !== null && (!$payment || $paymentMonths < 1 || $paymentMonths > 60))
            || ($ends && $ends->value < $start->value) || ($renewal && $cancelBy && $cancelBy->value > $renewal->value)) {
            throw new \InvalidArgumentException('Ungültige Vertragsdaten.');
        }
        foreach ([$payment, $renewal] as $day) {
            if ($day && $day->value < $start->value) { throw new \InvalidArgumentException('Termin liegt vor Vertragsbeginn.'); }
        }
    }
    public function schedule(Terms $terms, bool $correct = false): void
    {
        $date = $terms->from->value;
        if ($date < $this->start->value || ($this->ends && $date > $this->ends->value) || (!$this->terms && $date !== $this->start->value)) {
            throw new \InvalidArgumentException('Konditionen liegen außerhalb der Laufzeit oder fehlen zu Vertragsbeginn.');
        }
        if (isset($this->terms[$date]) !== $correct) {
            throw new \DomainException($correct ? 'Keine Konditionen für dieses Datum.' : 'Für dieses Datum gibt es bereits Konditionen.');
        }
        $this->terms[$date] = $terms;
        ksort($this->terms);
    }
    public function withdrawScheduledTerms(Day $from, Day $today): void
    {
        if ($from->value <= $today->value || $from->value === $this->start->value) {
            throw new \DomainException('Nur zukünftige Tarifänderungen können zurückgezogen werden.');
        }
        if (!isset($this->terms[$from->value])) {
            throw new \DomainException('Für dieses Datum ist keine Tarifänderung geplant.');
        }
        unset($this->terms[$from->value]);
    }

    /** @return list<Terms> */
    public function conditions(): array { return array_values($this->terms); }
    public function activeOn(Day $day): ?Terms
    {
        if ($this->ends && $day->value > $this->ends->value) { return null; }
        $active = null;
        foreach ($this->terms as $date => $terms) {
            if ($date > $day->value) { break; }
            $active = $terms;
        }
        return $active;
    }
    public function nextPayment(Day $today): ?Day
    {
        if (!$this->payment) { return null; }
        $next = $this->payment;
        if ($next->value < $today->value && $this->paymentMonths) {
            [$y, $m, $d] = array_map('intval', explode('-', $next->value));
            [$ty, $tm] = array_map('intval', explode('-', $today->value));
            $anchor = $y * 12 + $m - 1;
            $step = $this->paymentMonths;
            $offset = max(0, intdiv($ty * 12 + $tm - 1 - $anchor, $step)) * $step;
            do {
                $month = $anchor + $offset;
                $first = new \DateTimeImmutable(sprintf('%04d-%02d-01', intdiv($month, 12), $month % 12 + 1), new \DateTimeZone('UTC'));
                $next = new Day($first->format('Y-m-') . sprintf('%02d', min($d, (int)$first->format('t'))));
                $offset += $step;
            } while ($next->value < $today->value);
        }
        return $next->value >= $today->value && (!$this->ends || $next->value <= $this->ends->value) ? $next : null;
    }
}
