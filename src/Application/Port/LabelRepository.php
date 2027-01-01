<?php
declare(strict_types=1);
namespace SubsMan\Application\Port;

use SubsMan\Application\Label\{Label, LabelIcon, LabelKind, Logo};
use SubsMan\Domain\ValueObject\Profile;

interface LabelRepository
{
    /** @return list<Label> also entries without contracts */
    public function all(): array;
    /** Returns false if the entry already exists. */
    public function add(Label $label): bool;
    /** Clears the field in all contracts and periods and raises their revision. Returns false if the entry is missing. */
    public function remove(Label $label): bool;
    /** Raises the revision of every changed contract. Returns false if the entry is missing. */
    public function rename(LabelKind $kind, string $from, string $to): bool;
    /** @return list<Profile> profiles with a stored appearance */
    public function profiles(): array;
    public function saveProfile(Profile $profile): void;
    /** @return list<LabelIcon> */
    public function icons(): array;
    public function saveIcon(LabelIcon $icon): void;
    /** @return list<Logo> */
    public function logos(): array;
    public function saveLogo(Logo $logo): void;
}
