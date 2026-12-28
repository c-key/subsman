<?php
declare(strict_types=1);
namespace SubsMan\Application\Dto;

final readonly class Account
{
    public function __construct(public string $id, public string $email, public ?string $username = null)
    {
        if ($username !== null) { self::assertUsername($username); }
    }

    /** Without "@", so a username never equals the email address of another account. */
    public static function assertUsername(string $username): void
    {
        if (!preg_match('/\A[A-Za-z0-9][A-Za-z0-9._-]{1,39}\z/', $username)) { throw new \InvalidArgumentException('Ungültiger Benutzername.'); }
    }
}
