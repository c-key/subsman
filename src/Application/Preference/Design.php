<?php
declare(strict_types=1);
namespace SubsMan\Application\Preference;

use SubsMan\Domain\Exception\InvalidValue;

/** Name of a folder with colours and icons. Only the frontend knows which ones exist. */
final readonly class Design
{
    public function __construct(public string $name)
    {
        if (!preg_match('/\A[a-z0-9-]{1,40}\z/', $name)) { throw new InvalidValue('design'); }
    }
}
