<?php
declare(strict_types=1);

use SubsMan\Infrastructure\Installation;
use SubsMan\Presentation\Http\{HttpError, Kernel};

ini_set('display_errors', '0');
header('Cache-Control: no-store');
header('X-Content-Type-Options: nosniff');
header('Content-Type: application/json; charset=utf-8');
try {
    require dirname(__DIR__) . '/vendor/autoload.php';
    (new Kernel(new Installation()))->run();
} catch (Throwable $cause) {
    $error = class_exists(HttpError::class) ? HttpError::fromException($cause) : null;
    $status = $error?->status ?? 500;
    if ($status >= 500) { error_log($cause::class . ' in ' . $cause->getFile() . ':' . $cause->getLine()); }
    http_response_code($status);
    echo json_encode(['error'=>['code'=>$error?->key ?? 'server.failure']]);
}
