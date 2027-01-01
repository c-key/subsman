<?php
declare(strict_types=1);
namespace SubsMan\Application\Port;

use SubsMan\Application\Preference\{AgendaLayout, Channel, Design, Layout, Sender, TotalCurrency};

interface PreferenceRepository
{
    public function layout(): Layout;
    public function saveLayout(Layout $layout): void;
    public function agendaLayout(): AgendaLayout;
    public function saveAgendaLayout(AgendaLayout $layout): void;
    /** Null as long as the account follows the installation. */
    public function design(): ?Design;
    public function saveDesign(Design $design): void;
    public function currency(): TotalCurrency;
    public function saveCurrency(TotalCurrency $currency): void;
    public function sender(): Sender;
    public function saveSender(Sender $sender): void;
    /** Null for reminders by mail. */
    public function channel(): ?Channel;
    public function saveChannel(?Channel $channel): void;
}
