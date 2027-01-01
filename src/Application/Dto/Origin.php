<?php
declare(strict_types=1);
namespace SubsMan\Application\Dto;

/** Which admin invited an account and when the invitation was accepted. */
final readonly class Origin
{
    public function __construct(public string $admin, public int $accepted) {}
}
