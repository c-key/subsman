<?php
declare(strict_types=1);
namespace SubsMan\Presentation\Http;

use Nyholm\Psr7\Response;
use Psr\Http\Message\ResponseInterface;

final class JsonResponse
{
    /** @param array<string, mixed> $data */
    public static function of(array $data, int $status = 200): ResponseInterface
    {
        $flags = JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT;
        return new Response($status, ['Content-Type' => 'application/json; charset=utf-8'], json_encode($data, $flags));
    }

    public static function ok(): ResponseInterface { return self::of(['ok' => true]); }
}
