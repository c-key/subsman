<?php
declare(strict_types=1);
namespace SubsMan\Presentation\Http;

use Psr\Http\Message\ServerRequestInterface;
use SubsMan\Application\Access\{AccessRejected, RedeemCommand};
use SubsMan\Application\Exception\AccountRejected;

final class LinkInput
{
    public static function key(ServerRequestInterface $request): string
    {
        $key = ((array)$request->getParsedBody())['key'] ?? null;
        return is_string($key) ? $key : throw new AccessRejected('link.invalid');
    }

    public static function redeem(ServerRequestInterface $request): RedeemCommand
    {
        $in = Input::from($request);
        // Not trimmed: spaces may belong to a password.
        $password = ((array)$request->getParsedBody())['password'] ?? null;
        if (!is_string($password)) { throw new AccountRejected('invalid', 'newPassword'); }
        return new RedeemCommand(self::key($request), $in->text('email', ''), $in->text('username', ''), $password);
    }
}
