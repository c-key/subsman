<?php
declare(strict_types=1);
namespace SubsMan\Application\Label;

use SubsMan\Domain\Exception\InvalidValue;
use SubsMan\Domain\ValueObject\Labels;

/** Icon of a category or payment method. The name refers to a file of the frontend, empty for none. */
final readonly class LabelIcon
{
    public function __construct(public LabelKind $kind, public string $name, public string $icon)
    {
        if (!in_array($kind, [LabelKind::Category, LabelKind::PaymentMethod], true)) { throw new InvalidValue('kind'); }
        if ($name === '' || mb_strlen($name) > Labels::MAX_LENGTH) { throw new InvalidValue($kind->value); }
        if (!preg_match('/\A[a-z0-9-]{0,40}\z/', $icon)) { throw new InvalidValue('icon'); }
    }
}
