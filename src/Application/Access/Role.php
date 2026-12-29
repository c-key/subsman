<?php
declare(strict_types=1);
namespace SubsMan\Application\Access;

enum Role: string
{
    /** Sees contracts shared by others and has none of its own. */
    case Viewer = 'viewer';
    case Editor = 'editor';
    /** An editor who also manages accounts. */
    case Admin = 'admin';
}
