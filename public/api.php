<?php
declare(strict_types=1);

use SubsMan\Infrastructure\Bootstrap;
use Psr\Log\LoggerInterface;
use SubsMan\Presentation\Http\{HttpError, Kernel};

ini_set('display_errors', '0');
header('Cache-Control: no-store');
header('X-Content-Type-Options: nosniff');
header('Content-Type: application/json; charset=utf-8');
try {
    require dirname(__DIR__) . '/vendor/autoload.php';
    $container = Bootstrap::container();
    $logger = $container->get(LoggerInterface::class);
    $container->get(Kernel::class)->run();
} catch (Throwable $cause) {
    $error = class_exists(HttpError::class) ? HttpError::fromException($cause) : null;
    $status = $error?->status ?? 500;
    if ($status >= 500) {
        try {
            if (isset($logger)) { $logger->error('API failure', ['type' => $cause::class]); }
            else { error_log($cause::class); }
        } catch (Throwable) { error_log($cause::class); }
    }
    http_response_code($status);
    echo json_encode(['error'=>['code'=>$error?->key ?? 'server.failure']]);
}
