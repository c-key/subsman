<?php
declare(strict_types=1);
namespace SubsMan\Presentation\Http;

use Psr\Http\Message\ServerRequestInterface;
use SubsMan\Application\Exception\Conflict;
use SubsMan\Domain\Exception\InvalidValue;
use SubsMan\Domain\ValueObject\{Billing, Cycle, CycleUnit, Day};

/** Typed access to JSON fields. Never converts between types. */
final readonly class Input
{
    /** @param array<array-key, mixed> $data */
    public function __construct(private array $data) {}

    public static function from(ServerRequestInterface $request): self { return new self((array)$request->getParsedBody()); }

    public function has(string $key): bool { return isset($this->data[$key]); }

    public function text(string $key, ?string $default = null): string
    {
        $value = $this->data[$key] ?? $default;
        if (!is_string($value)) { throw new InvalidValue($key); }
        return trim($value);
    }

    /** @return list<string> without duplicates */
    public function texts(string $key): array
    {
        $values = $this->data[$key] ?? [];
        if (!is_array($values) || !array_all($values, static fn(mixed $value): bool => is_string($value))) { throw new InvalidValue($key); }
        return array_values(array_unique(array_map(trim(...), $values)));
    }

    public function integer(string $key): ?int
    {
        $value = $this->data[$key] ?? null;
        if ($value !== null && !is_int($value)) { throw new InvalidValue($key); }
        return $value;
    }

    /** @return list<int>|null */
    public function integers(string $key): ?array
    {
        $values = $this->data[$key] ?? null;
        if ($values === null) { return null; }
        if (!is_array($values) || !array_all($values, static fn(mixed $value): bool => is_int($value))) { throw new InvalidValue($key); }
        return array_values($values);
    }

    public function flag(string $key, bool $default): bool
    {
        $value = $this->data[$key] ?? $default;
        if (!is_bool($value)) { throw new InvalidValue($key); }
        return $value;
    }

    public function day(string $key): ?Day
    {
        $value = $this->text($key, '');
        if ($value === '') { return null; }
        // Leaves room for calendar arithmetic, a four-digit year must never overflow.
        if ($value < '1970-01-01' || $value > '2199-12-31') { throw new InvalidValue($key); }
        try {
            return new Day($value);
        } catch (\InvalidArgumentException) {
            throw new InvalidValue($key);
        }
    }

    public function requiredDay(string $key): Day { return $this->day($key) ?? throw new InvalidValue($key); }

    public function cycle(string $key): ?Cycle
    {
        $value = $this->data[$key] ?? null;
        if ($value === null) { return null; }
        $count = $value->count ?? null;
        $unit = $value->unit ?? null;
        if (!is_int($count) || !is_string($unit)) { throw new InvalidValue($key); }
        try {
            return new Cycle($count, CycleUnit::from($unit));
        } catch (\InvalidArgumentException | \ValueError) {
            throw new InvalidValue($key);
        }
    }

    public function billing(string $dayKey, string $cycleKey): ?Billing
    {
        $first = $this->day($dayKey);
        $cycle = $this->cycle($cycleKey);
        if (!$first && $cycle) { throw new InvalidValue($dayKey, 'Turnus ohne ersten Zahlungstermin.'); }
        return $first ? new Billing($first, $cycle) : null;
    }

    public function revision(): int
    {
        $value = $this->data['revision'] ?? null;
        return is_int($value) ? $value : throw new Conflict('Revision fehlt.');
    }
}
