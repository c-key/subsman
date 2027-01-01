<?php
declare(strict_types=1);
namespace SubsMan\Application\Label;

use SubsMan\Domain\Exception\InvalidValue;
use SubsMan\Domain\ValueObject\Labels;

final readonly class Label
{
    /** @param int $contracts number of contracts using the entry in any period */
    public function __construct(public LabelKind $kind, public string $name, public int $contracts = 0)
    {
        if ($name === '' || mb_strlen($name) > Labels::MAX_LENGTH) { throw new InvalidValue($kind->value); }
    }
}
