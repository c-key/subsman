<?php
declare(strict_types=1);
namespace SubsMan\Domain\ValueObject;

final readonly class Day implements \Stringable
{
    public function __construct(public string $value)
    {
        if (!preg_match('/\A([0-9]{4})-([0-9]{2})-([0-9]{2})\z/', $value, $m) || !checkdate((int)$m[2], (int)$m[3], (int)$m[1])) {
            throw new \InvalidArgumentException('Ungültiges Datum.');
        }
    }

    #[\Override]
    public function __toString(): string { return $this->value; }

    public function isBefore(self $other): bool { return $this->value < $other->value; }

    public function plusDays(int $days): self
    {
        return new self($this->date()->modify(sprintf('%+d days', $days))->format('Y-m-d'));
    }

    public function minus(int $days): self { return $this->plusDays(-$days); }

    /** Keeps the day of month and falls back to the month's last day where it does not exist. */
    public function plusMonths(int $months): self
    {
        [$year, $month, $day] = array_map('intval', explode('-', $this->value));
        $index = $year * 12 + $month - 1 + $months;
        $first = new \DateTimeImmutable(sprintf('%04d-%02d-01', intdiv($index, 12), $index % 12 + 1), new \DateTimeZone('UTC'));
        return new self($first->format('Y-m-') . sprintf('%02d', min($day, (int)$first->format('t'))));
    }

    public function daysUntil(self $other): int
    {
        return (int)$this->date()->diff($other->date())->format('%r%a');
    }

    private function date(): \DateTimeImmutable
    {
        return new \DateTimeImmutable($this->value, new \DateTimeZone('UTC'));
    }
}
