<?php
declare(strict_types=1);
namespace SubsMan\Application\Label;

use SubsMan\Application\Exception\LabelMissing;
use SubsMan\Application\Port\LabelRepository;
use SubsMan\Domain\Exception\InvalidValue;
use SubsMan\Domain\ValueObject\Labels;

/** Renames an entry in all contracts and periods. An existing target name merges both. */
final readonly class RenameLabelHandler
{
    public function __construct(private LabelRepository $labels) {}

    public function handle(RenameLabelCommand $command): void
    {
        if ($command->to === '' || mb_strlen($command->to) > Labels::MAX_LENGTH) { throw new InvalidValue($command->kind->value); }
        if ($command->from === '') { throw new InvalidValue('from'); }
        if ($command->from === $command->to) { return; }
        if (!$this->labels->rename($command->kind, $command->from, $command->to)) { throw new LabelMissing('Eintrag nicht mehr vorhanden.'); }
    }
}
