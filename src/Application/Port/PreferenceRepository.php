<?php
declare(strict_types=1);
namespace SubsMan\Application\Port;

use SubsMan\Application\Preference\Layout;

interface PreferenceRepository
{
    public function layout(): Layout;
    public function saveLayout(Layout $layout): void;
}
