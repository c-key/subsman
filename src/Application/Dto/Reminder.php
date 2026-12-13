<?php
declare(strict_types=1);
namespace Vertragsplaner\Application\Dto;

use Vertragsplaner\Domain\ValueObject\Day;

final readonly class Reminder
{
    public function __construct(public string $key, public string $name, public string $kind, public Day $date, public Day $notifyOn) {}
}
