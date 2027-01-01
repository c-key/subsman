<?php
declare(strict_types=1);
namespace SubsMan\Application\Port;

use SubsMan\Application\Dto\ReminderRun;

interface ReminderRunLog
{
    public function save(ReminderRun $run): void;
    public function last(): ?ReminderRun;
}
