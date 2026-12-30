<?php
declare(strict_types=1);

use Nyholm\Psr7\Factory\Psr17Factory;
use Nyholm\Psr7Server\ServerRequestCreator;
use Psr\Log\LoggerInterface;
use SubsMan\Infrastructure\Bootstrap;
use SubsMan\Presentation\Http\{HttpError, Kernel};

ini_set('display_errors', '0');
header_remove('X-Powered-By');
header('Cache-Control: no-store');
header('X-Content-Type-Options: nosniff');
header("Content-Security-Policy: default-src 'none'; frame-ancestors 'none'");
header('Content-Type: application/json; charset=utf-8');
try {
    require dirname(__DIR__, 2) . '/vendor/autoload.php';
    $container = Bootstrap::container();
    $factory = new Psr17Factory();
    $request = (new ServerRequestCreator($factory, $factory, $factory, $factory))->fromGlobals();
    $response = $container->get(Kernel::class)->handle($request);
} catch (Throwable $cause) {
    $error = class_exists(HttpError::class) ? HttpError::fromException($cause) : null;
    if (($error->status ?? 500) >= 500) {
        // Type only: messages may contain contract data or paths.
        try {
            if (isset($container)) { $container->get(LoggerInterface::class)->error('API failure', ['type' => $cause::class]); }
            else { error_log($cause::class); }
        } catch (Throwable) { error_log($cause::class); }
    }
    $response = $error?->response();
}
if (!$response) {
    http_response_code(500);
    echo '{"error":{"code":"server.failure"}}';
    exit;
}
http_response_code($response->getStatusCode());
foreach ($response->getHeaders() as $name => $values) { header($name . ': ' . implode(', ', $values)); }
$body = $response->getBody();
while (!$body->eof()) { echo $body->read(65536); }
