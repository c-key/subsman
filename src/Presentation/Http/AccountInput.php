<?php
declare(strict_types=1);
namespace SubsMan\Presentation\Http;

use Psr\Http\Message\ServerRequestInterface;
use SubsMan\Application\Account\ChangeAccountCommand;
use SubsMan\Application\Exception\AccountRejected;

final class AccountInput
{
    public static function change(string $id, ServerRequestInterface $request): ChangeAccountCommand
    {
        $data = (array)$request->getParsedBody();
        // Not trimmed: spaces may belong to a password.
        $text = static fn(string $key): string => is_string($data[$key] ?? null) ? $data[$key] : throw new AccountRejected('invalid', $key);
        return new ChangeAccountCommand($id, $text('email'), $text('username'), $text('newPassword'), $text('currentPassword'));
    }
}
