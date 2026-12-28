<?php
declare(strict_types=1);
namespace SubsMan\Application\Exception;

/** Reason and field reach the client. */
final class AccountRejected extends \RuntimeException
{
    /** @param 'invalid'|'taken'|'password' $reason */
    public function __construct(public readonly string $reason, public readonly string $field)
    {
        parent::__construct($reason . ': ' . $field);
    }
}
