<?php
declare(strict_types=1);
namespace SubsMan\Application\Dto;

/** Result of one run over all accounts. */
final readonly class ReminderRun
{
    /** @param int $failed accounts whose reminders could not all be sent */
    public function __construct(public int $finished, public int $sent, public int $failed) {}
}
