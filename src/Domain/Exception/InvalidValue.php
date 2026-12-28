<?php
declare(strict_types=1);
namespace SubsMan\Domain\Exception;

/** A rejected input value. The field name reaches the client, the message does not. */
final class InvalidValue extends \InvalidArgumentException
{
    public function __construct(public readonly string $field, string $message = 'Ungültiger Wert.')
    {
        parent::__construct($field . ': ' . $message);
    }
}
