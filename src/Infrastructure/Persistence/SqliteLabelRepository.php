<?php
declare(strict_types=1);
namespace SubsMan\Infrastructure\Persistence;

use SubsMan\Application\Label\{LabelIcon, LabelKind};
use SubsMan\Application\Port\LabelRepository;
use SubsMan\Domain\ValueObject\Profile;

final readonly class SqliteLabelRepository implements LabelRepository
{
    public function __construct(private SqlStatements $sql) {}

    #[\Override]
    public function rename(LabelKind $kind, string $from, string $to): bool
    {
        return $this->sql->transaction(function () use ($kind, $from, $to): bool {
            $names = ['from' => $from, 'to' => $to];
            if ($kind === LabelKind::Provider) { $this->sql->execute('labels/touch-provider', [$from]); }
            $changed = $this->sql->execute(match ($kind) {
                LabelKind::Provider => 'labels/rename-provider',
                LabelKind::PaymentMethod => 'labels/rename-payment-method',
                LabelKind::Category => 'labels/rename-category',
                LabelKind::Profile => 'labels/rename-profile',
            }, $names)->rowCount();
            if ($changed > 0) { $this->moveAppearance($kind, $names); }
            return $changed > 0;
        });
    }

    /**
     * When both entries have an appearance, the target keeps its own.
     * @param array{from: string, to: string} $names
     */
    private function moveAppearance(LabelKind $kind, array $names): void
    {
        if ($kind === LabelKind::Profile) {
            $this->sql->execute('labels/move-profile', $names);
            $this->sql->execute('labels/drop-profile', [$names['from']]);
            return;
        }
        $this->sql->execute('labels/move-icon', ['kind' => $kind->value] + $names);
        $this->sql->execute('labels/drop-icon', [$kind->value, $names['from']]);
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
