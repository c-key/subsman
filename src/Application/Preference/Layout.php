<?php
declare(strict_types=1);
namespace SubsMan\Application\Preference;

/** How the list shows contracts. */
enum Layout: string
{
    case Cards = 'cards';
    case Table = 'table';
}
