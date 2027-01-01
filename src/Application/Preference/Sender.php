<?php
declare(strict_types=1);
namespace SubsMan\Application\Preference;

use SubsMan\Domain\Exception\InvalidValue;

/** Name and address printed on letters, one line each. */
final readonly class Sender
{
    public function __construct(public string $lines)
    {
        if (mb_strlen($lines) > 500) { throw new InvalidValue('sender', 'Text zu lang.'); }
    }
}
