<?php
declare(strict_types=1);
namespace SubsMan\Presentation\Http;

use Psr\Http\Message\ServerRequestInterface;

/** Checks the API's request rules, shortens the path to the route and the JSON object as parsed body. */
final class JsonRequest
{
    private const int LIMIT = 32768;

    public static function prepare(ServerRequestInterface $request): ServerRequestInterface
    {
        $request = $request->withUri($request->getUri()->withPath(self::route($request)));
        return $request->withParsedBody($request->getMethod() === 'GET' ? [] : self::body($request));
    }

    /** The part of the address after the folder of index.php. The application may be installed in a subfolder. */
    private static function route(ServerRequestInterface $request): string
    {
        $folder = rtrim(str_replace('\\', '/', dirname((string)($request->getServerParams()['SCRIPT_NAME'] ?? ''))), '/') . '/';
        $path = $request->getUri()->getPath();
        if (!str_starts_with($path, $folder)) { throw new HttpError(404, 'request.route'); }
        return '/' . substr($path, strlen($folder));
    }

    /** @return array<string, mixed> */
    private static function body(ServerRequestInterface $request): array
    {
        $type = strtolower(trim(explode(';', $request->getHeaderLine('Content-Type'))[0]));
        if ($type !== 'application/json' || $request->getHeaderLine('X-Vertragsplaner') !== '1') {
            throw new HttpError(415, 'request.headers');
        }
        $stream = $request->getBody();
        $raw = '';
        // A stream may return less than requested, so read until the limit is exceeded or the body ends.
        while (strlen($raw) <= self::LIMIT && !$stream->eof()) { $raw .= $stream->read(self::LIMIT + 1 - strlen($raw)); }
        if (strlen($raw) > self::LIMIT) { throw new HttpError(413, 'request.size'); }
        try {
            $data = json_decode($raw, false, 16, JSON_THROW_ON_ERROR);
        } catch (\JsonException) {
            throw new HttpError(400, 'request.json');
        }
        if (!$data instanceof \stdClass) { throw new HttpError(400, 'request.json'); }
        return (array)$data;
    }
}
