<?php
declare(strict_types=1);
namespace SubsMan\Application\Port;

use SubsMan\Application\Label\{LabelIcon, LabelKind};
use SubsMan\Domain\ValueObject\Profile;

interface LabelRepository
{
    /** Raises the revision of every changed contract. Returns false if no contract uses the name. */
    public function rename(LabelKind $kind, string $from, string $to): bool;
    /** @return list<Profile> profiles with a stored appearance */
    public function profiles(): array;
    public function saveProfile(Profile $profile): void;
    /** @return list<LabelIcon> */
    public function icons(): array;
    public function saveIcon(LabelIcon $icon): void;
}
