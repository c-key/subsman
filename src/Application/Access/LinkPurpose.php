<?php
declare(strict_types=1);
namespace SubsMan\Application\Access;

enum LinkPurpose: string
{
    case Invite = 'invite';
    case Reset = 'reset';
}
