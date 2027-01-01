<?php
declare(strict_types=1);
namespace SubsMan\Application\Preference;

/** How the agenda shows dates. */
enum AgendaLayout: string
{
    case List = 'list';
    case Calendar = 'calendar';
}
