<?php
declare(strict_types=1);
namespace SubsMan\Domain\ValueObject;

use SubsMan\Domain\Exception\InvalidValue;

/** Amount in the currency's smallest unit, never a float. */
final readonly class Money
{
    public const int LIMIT = 999_999_999_999;

    public function __construct(public int $minor, public string $currency)
    {
        if ($minor < 0 || $minor > self::LIMIT) { throw new InvalidValue('minor'); }
        if (!preg_match('/\A[A-Z]{3}\z/', $currency)) { throw new InvalidValue('currency'); }
    }
}
