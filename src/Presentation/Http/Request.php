<?php
declare(strict_types=1);
namespace SubsMan\Presentation\Http;

final readonly class Request
{
    private const LIMIT = 32768;

    private function __construct(public string $method, public string $route, public array $data) {}

    public static function capture(): self
    {
        $method = $_SERVER['REQUEST_METHOD'];
        $raw = $method === 'GET' ? '' : file_get_contents('php://input', false, null, 0, self::LIMIT + 1);
        if ($raw === false) { throw new HttpError(400, 'request.json'); }
        return self::parse($method, $_GET['route'] ?? '', $_SERVER, $raw);
    }

    public static function parse(string $method, mixed $route, array $server, string $raw): self
    {
        if (!is_string($route)) { throw new HttpError(400, 'request.route'); }
        if ($method === 'GET') { return new self($method, $route, []); }
        $type = strtolower(trim(explode(';', $server['CONTENT_TYPE'] ?? '')[0]));
        if ($type !== 'application/json' || ($server['HTTP_X_VERTRAGSPLANER'] ?? '') !== '1') {
            throw new HttpError(415, 'request.headers');
        }
        if (strlen($raw) > self::LIMIT) { throw new HttpError(413, 'request.size'); }
        try {
            $data = json_decode($raw, false, 16, JSON_THROW_ON_ERROR);
        } catch (\JsonException) {
            throw new HttpError(400, 'request.json');
        }
        if (!$data instanceof \stdClass) { throw new HttpError(400, 'request.json'); }
        return new self($method, $route, (array)$data);
    }
}
