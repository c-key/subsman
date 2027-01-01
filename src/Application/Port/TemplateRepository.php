<?php
declare(strict_types=1);
namespace SubsMan\Application\Port;

use SubsMan\Application\Template\Template;

interface TemplateRepository
{
    /** @return list<Template> ordered by name */
    public function all(): array;
    /** Replaces a template with the same name. */
    public function save(Template $template): void;
    public function remove(string $name): void;
}
