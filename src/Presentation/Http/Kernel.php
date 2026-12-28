<?php
declare(strict_types=1);
namespace SubsMan\Presentation\Http;

use Nyholm\Psr7\{Response, Stream};
use Psr\Http\Message\{ResponseInterface, ServerRequestInterface};
use Psr\Http\Server\RequestHandlerInterface;
use SubsMan\Application\Account\ChangeAccountHandler;
use SubsMan\Infrastructure\{Installation, Sqlite};

final readonly class Kernel implements RequestHandlerInterface
{
    public function __construct(private Installation $app) {}

    #[\Override]
    public function handle(ServerRequestInterface $request): ResponseInterface
    {
        $session = new Session($this->app->accounts, (bool)($this->app->config['allow_http_local'] ?? false));
        $session->start($request->getServerParams());
        $request = JsonRequest::prepare($request);
        $action = $request->getMethod() . ' ' . $request->getUri()->getPath();
        if ($action === 'POST /login') {
            $session->login((array)$request->getParsedBody(), $request->getServerParams()['REMOTE_ADDR'] ?? '');
            return JsonResponse::ok();
        }
        $id = $session->accountId();
        if ($action === 'POST /logout') {
            $session->logout();
            return JsonResponse::ok();
        }
        if ($action === 'PUT /account') {
            $session->limitAttempts($request->getServerParams()['REMOTE_ADDR'] ?? '');
            (new ChangeAccountHandler($this->app->accounts))->handle(AccountInput::change($id, $request));
            $session->renew($id);
            return JsonResponse::ok();
        }
        session_write_close();
        $account = $this->app->accounts->get($id) ?? throw new HttpError(401, 'auth.required');
        $store = $this->app->store($id);
        $router = ApiRoutes::router($store->contracts, $store->payments, $store->labels, $store->preferences, $store->views, $this->app->today());
        $router->map('GET', '/account', static fn(): ResponseInterface => JsonResponse::of(['username' => $account->username ?? '', 'email' => $account->email]));
        $router->map('GET', '/export', fn(): ResponseInterface => $this->export($store));
        return $router->dispatch($request);
    }

    private function export(Sqlite $store): ResponseInterface
    {
        $file = tempnam($this->app->data, 'snapshot-');
        if ($file === false) { throw new \RuntimeException('Exportdatei nicht verfügbar.'); }
        try {
            $store->exportTo($file);
            $source = fopen($file, 'rb');
            $copy = fopen('php://temp', 'w+b');
            if (!$source || !$copy || stream_copy_to_stream($source, $copy) === false) { throw new \RuntimeException('Export nicht lesbar.'); }
            fclose($source);
            rewind($copy);
        } finally { unlink($file); }
        return new Response(200, [
            'Content-Type' => 'application/vnd.sqlite3',
            'Content-Disposition' => 'attachment; filename="vertraege.sqlite"',
        ], Stream::create($copy));
    }
}
