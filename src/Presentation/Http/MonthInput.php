<?php
declare(strict_types=1);
namespace SubsMan\Presentation\Http;

use SubsMan\Domain\ValueObject\Day;

final class MonthInput
{
    /** @param string $month such as 2026-12, with the same limits as dates of contracts */
    public static function firstDay(string $month, string $error): Day
    {
        if ($month < '1970-01' || $month > '2199-12') { throw new HttpError(422, $error); }
        try {
            return new Day($month . '-01');
        } catch (\InvalidArgumentException) {
            throw new HttpError(422, $error);
        }
    }
}
