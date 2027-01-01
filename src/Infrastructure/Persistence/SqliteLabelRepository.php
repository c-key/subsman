<?php
declare(strict_types=1);
namespace SubsMan\Infrastructure\Persistence;

use SubsMan\Application\Label\{Label, LabelIcon, LabelKind, Logo};
use SubsMan\Application\Port\{LabelRepository, TemplateRepository};
use SubsMan\Domain\ValueObject\Profile;

final readonly class SqliteLabelRepository implements LabelRepository
{
    public function __construct(private SqlStatements $sql, private TemplateRepository $templates) {}

    #[\Override]
    public function all(): array
    {
        return array_map(
            static fn(array $row): Label => new Label(LabelKind::from($row['kind']), $row['name'], $row['contracts']),
            array_values($this->sql->execute('labels/all')->fetchAll()),
        );
    }

    #[\Override]
    public function add(Label $label): bool
    {
        return $this->sql->execute('labels/add', [$label->kind->value, $label->name])->rowCount() > 0;
    }

    #[\Override]
    public function remove(Label $label): bool
    {
        return $this->sql->transaction(function () use ($label): bool {
            if (!$this->replace($label->kind, $label->name, '')) { return false; }
            $this->dropBelongings($label->kind, $label->name);
            return true;
        });
    }

    #[\Override]
    public function rename(LabelKind $kind, string $from, string $to): bool
    {
        return $this->sql->transaction(function () use ($kind, $from, $to): bool {
            if (!$this->replace($kind, $from, $to)) { return false; }
            $this->sql->execute('labels/add', [$kind->value, $to]);
            $this->moveBelongings($kind, ['from' => $from, 'to' => $to]);
            return true;
        });
    }

    /** Drops the old entry and writes the new name, empty for none, into the contracts. */
    private function replace(LabelKind $kind, string $from, string $to): bool
    {
        if ($this->sql->execute('labels/remove', [$kind->value, $from])->rowCount() === 0) { return false; }
        if ($kind === LabelKind::Tag) { $this->replaceTag($from, $to); }
        else {
            if ($kind === LabelKind::Provider) { $this->sql->execute('labels/touch-provider', [$from]); }
            $this->sql->execute(match ($kind) {
                LabelKind::Provider => 'labels/rename-provider',
                LabelKind::PaymentMethod => 'labels/rename-payment-method',
                LabelKind::Category => 'labels/rename-category',
                LabelKind::Profile => 'labels/rename-profile',
            }, ['from' => $from, 'to' => $to]);
        }
        foreach ($this->templates->all() as $template) { $this->templates->save($template->withLabel($kind, $from, $to)); }
        return true;
    }

    /** A contract may already have the new tag. */
    private function replaceTag(string $from, string $to): void
    {
        $this->sql->execute('labels/touch-tag', [$from]);
        if ($to !== '') { $this->sql->execute('labels/copy-tag', ['from' => $from, 'to' => $to]); }
        $this->sql->execute('labels/drop-tag', [$from]);
    }

    /**
     * When both entries have an appearance or a budget, the target keeps its own.
     * @param array{from: string, to: string} $names
     */
    private function moveBelongings(LabelKind $kind, array $names): void
    {
        if ($kind === LabelKind::Category) { $this->sql->execute('budgets/move', $names); }
        match ($kind) {
            LabelKind::Profile => $this->sql->execute('labels/move-profile', $names),
            LabelKind::Provider => $this->sql->execute('labels/move-logo', $names),
            default => $this->sql->execute('labels/move-icon', ['kind' => $kind->value] + $names),
        };
        $this->dropBelongings($kind, $names['from']);
    }

    private function dropBelongings(LabelKind $kind, string $name): void
    {
        if ($kind === LabelKind::Category) { $this->sql->execute('budgets/drop-category', [$name]); }
        match ($kind) {
            LabelKind::Profile => $this->sql->execute('labels/drop-profile', [$name]),
            LabelKind::Provider => $this->sql->execute('labels/drop-logo', [$name]),
            default => $this->sql->execute('labels/drop-icon', [$kind->value, $name]),
        };
    }

    #[\Override]
    public function logos(): array
    {
        return array_map(
            static fn(array $row): Logo => new Logo($row['name'], $row['image']),
            array_values($this->sql->execute('labels/logos')->fetchAll()),
        );
    }

    #[\Override]
    public function saveLogo(Logo $logo): void
    {
        if ($logo->image === '') { $this->sql->execute('labels/drop-logo', [$logo->name]); }
        else { $this->sql->execute('labels/put-logo', [$logo->name, $logo->image]); }
    }

    #[\Override]
    public function icons(): array
    {
        return array_map(
            static fn(array $row): LabelIcon => new LabelIcon(LabelKind::from($row['kind']), $row['name'], $row['icon']),
            array_values($this->sql->execute('labels/icons')->fetchAll()),
        );
    }

    #[\Override]
    public function saveIcon(LabelIcon $icon): void
    {
        if ($icon->icon === '') { $this->sql->execute('labels/drop-icon', [$icon->kind->value, $icon->name]); }
        else { $this->sql->execute('labels/put-icon', [$icon->kind->value, $icon->name, $icon->icon]); }
    }

    #[\Override]
    public function profiles(): array
    {
        return array_map(
            static fn(array $row): Profile => new Profile($row['name'], $row['color'], $row['image']),
            array_values($this->sql->execute('labels/profiles')->fetchAll()),
        );
    }

    #[\Override]
    public function saveProfile(Profile $profile): void
    {
        $this->sql->execute('labels/put-profile', [$profile->name, $profile->color, $profile->image]);
    }
}
