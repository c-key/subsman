<?php
declare(strict_types=1);
namespace Vertragsplaner\Domain\ValueObject;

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
