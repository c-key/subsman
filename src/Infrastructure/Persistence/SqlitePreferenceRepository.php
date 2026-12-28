<?php
declare(strict_types=1);
namespace SubsMan\Infrastructure\Persistence;

use SubsMan\Application\Port\PreferenceRepository;
use SubsMan\Application\Preference\Layout;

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
}
