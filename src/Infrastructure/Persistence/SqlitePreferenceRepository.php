<?php
declare(strict_types=1);
namespace SubsMan\Infrastructure\Persistence;

use SubsMan\Application\Port\PreferenceRepository;
use SubsMan\Application\Preference\{AgendaLayout, Design, Layout};

final readonly class SqlitePreferenceRepository implements PreferenceRepository
{
    public function __construct(private SqlStatements $sql) {}

    #[\Override]
    public function layout(): Layout
    {
        return Layout::tryFrom((string)$this->sql->execute('preferences/get', ['layout'])->fetchColumn()) ?? Layout::Cards;
    }

    #[\Override]
    public function saveLayout(Layout $layout): void
    {
        $this->sql->execute('preferences/put', ['layout', $layout->value]);
    }

    #[\Override]
    public function agendaLayout(): AgendaLayout
    {
        return AgendaLayout::tryFrom((string)$this->sql->execute('preferences/get', ['agenda'])->fetchColumn()) ?? AgendaLayout::List;
    }

    #[\Override]
    public function saveAgendaLayout(AgendaLayout $layout): void
    {
        $this->sql->execute('preferences/put', ['agenda', $layout->value]);
    }

    #[\Override]
    public function design(): ?Design
    {
        $name = $this->sql->execute('preferences/get', ['design'])->fetchColumn();
        return is_string($name) ? new Design($name) : null;
    }

    #[\Override]
    public function saveDesign(Design $design): void
    {
        $this->sql->execute('preferences/put', ['design', $design->name]);
    }
}
