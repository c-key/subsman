<?php
declare(strict_types=1);
namespace SubsMan\Application\Account;

use SubsMan\Application\Exception\AccountRejected;

/** Rules for account data, shared by the console and the account page. */
final class AccountRules
{
    public static function email(string $value): string
    {
        $email = strtolower(trim($value));
        if (strlen($email) > 254 || !filter_var($email, FILTER_VALIDATE_EMAIL)) { throw new AccountRejected('invalid', 'email'); }
        return $email;
    }

    /** Without "@", so a username never equals the email address of another account. */
    public static function username(string $value): ?string
    {
        $username = trim($value);
        if ($username === '') { return null; }
        if (!preg_match('/\A[A-Za-z0-9][A-Za-z0-9._-]{1,39}\z/', $username)) { throw new AccountRejected('invalid', 'username'); }
        return $username;
    }

    public static function hash(#[\SensitiveParameter] string $password): string
    {
        // bcrypt ignores everything after 72 bytes and rejects null bytes.
        if (strlen($password) < 12 || strlen($password) > 72 || str_contains($password, "\0")) { throw new AccountRejected('invalid', 'newPassword'); }
        return password_hash($password, PASSWORD_DEFAULT);
    }
}
