<?php
declare(strict_types=1);
namespace SubsMan\Infrastructure\Persistence;

use SubsMan\Application\Port\TemplateRepository;
use SubsMan\Application\Template\Template;

final readonly class SqliteTemplateRepository implements TemplateRepository
{
    public function __construct(private SqlStatements $sql) {}

    #[\Override]
    public function all(): array
    {
        return array_map(
            static fn(array $row): Template => new Template($row['name'], json_decode($row['fields'], true, flags: JSON_THROW_ON_ERROR)),
            array_values($this->sql->execute('templates/all')->fetchAll()),
        );
    }

    #[\Override]
    public function save(Template $template): void
    {
        $this->sql->execute('templates/put', [$template->name, json_encode($template->fields, JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE)]);
    }

    #[\Override]
    public function remove(string $name): void { $this->sql->execute('templates/remove', [$name]); }
}
