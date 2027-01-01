<?php
declare(strict_types=1);
namespace SubsMan\Application\Preference;

use SubsMan\Domain\Exception\InvalidValue;

/** Currency all sums are converted to. Empty means one sum per currency. */
final readonly class TotalCurrency
{
    public function __construct(public string $code)
    {
        if (!preg_match('/\A(?:[A-Z]{3})?\z/', $code)) { throw new InvalidValue('currency'); }
    }
}
