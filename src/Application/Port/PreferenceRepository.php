<?php
declare(strict_types=1);
namespace SubsMan\Application\Port;

use SubsMan\Application\Preference\{AgendaLayout, Design, Layout};

interface PreferenceRepository
{
    public function layout(): Layout;
    public function saveLayout(Layout $layout): void;
    public function agendaLayout(): AgendaLayout;
    public function saveAgendaLayout(AgendaLayout $layout): void;
    /** Null as long as the account follows the installation. */
    public function design(): ?Design;
    public function saveDesign(Design $design): void;
}
