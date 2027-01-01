<?php
declare(strict_types=1);
namespace SubsMan\Domain\ValueObject;

use SubsMan\Domain\Exception\InvalidValue;

/** Appearance of a profile. The image is a small data URL, empty for none. */
final readonly class Profile
{
    public function __construct(public string $name, public string $color, public string $image = '')
    {
        if ($name === '' || mb_strlen($name) > Labels::MAX_LENGTH) { throw new InvalidValue('profile'); }
        if (!Labels::isColor($color)) { throw new InvalidValue('color'); }
        if ($image !== '' && !Picture::isValid($image)) { throw new InvalidValue('image'); }
    }
}
