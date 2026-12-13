<?php
declare(strict_types=1);
namespace Vertragsplaner\Domain\ValueObject;

final readonly class Money
{
    public function __construct(public int $minor, public string $currency)
    {
        if ($minor < 0 || $minor > 999999999 || !preg_match('/\A[A-Z]{3}\z/', $currency)) {
            throw new \InvalidArgumentException('Ungültiger Betrag oder Währungscode.');
        }
    }
}
