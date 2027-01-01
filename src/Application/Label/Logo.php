<?php
declare(strict_types=1);
namespace SubsMan\Application\Label;

use SubsMan\Domain\Exception\InvalidValue;
use SubsMan\Domain\ValueObject\{Labels, Picture};

/** Logo of a provider as a small data URL, empty for none. */
final readonly class Logo
{
    public function __construct(public string $name, public string $image)
    {
        if ($name === '' || mb_strlen($name) > Labels::MAX_LENGTH) { throw new InvalidValue('provider'); }
        if ($image !== '' && !Picture::isValid($image)) { throw new InvalidValue('image'); }
    }
}
