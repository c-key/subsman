<?php
declare(strict_types=1);
namespace SubsMan\Application\Label;

final readonly class RenameLabelCommand
{
    public function __construct(public LabelKind $kind, public string $from, public string $to) {}
}
