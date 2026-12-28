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
        $request = JsonRequest::prepare($request);
        $action = $request->getMethod() . ' ' . $request->getUri()->getPath();
        if ($action === 'GET /design') { return JsonResponse::of(['design' => $this->app->design()]); }
        if (str_starts_with($action, 'GET /calendar/')) {
            $session->requireHttps($request->getServerParams());
            return $this->subscription(substr($action, strlen('GET /calendar/')), $request);
        }
        $session->start($request->getServerParams());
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
        return $this->accountData($id, $request);
    }

    private function accountData(string $id, ServerRequestInterface $request): ResponseInterface
    {
        $account = $this->app->accounts->get($id) ?? throw new HttpError(401, 'auth.required');
        $store = $this->app->store($id);
        $router = ApiRoutes::router(
            $store->contracts, $store->payments, $store->labels, $store->preferences, $store->budgets, $store->views, $store->costs, $store->month, $this->app->today(),
        );
        $router->map('GET', '/account', fn(): ResponseInterface => JsonResponse::of([
            'username' => $account->username ?? '', 'email' => $account->email, 'calendar' => $this->app->calendars->isOpen($id),
            'design' => $store->preferences->design()->name ?? $this->app->design(),
        ]));
        $router->map('GET', '/calendar', fn(ServerRequestInterface $r): ResponseInterface => $this->calendar($store, $r));
        $router->map('POST', '/calendar', fn(): ResponseInterface => JsonResponse::of(['key' => $this->app->calendars->open($id)], 201));
        $router->map('DELETE', '/calendar', function () use ($id): ResponseInterface {
            $this->app->calendars->close($id);
            return JsonResponse::ok();
        });
        $router->map('GET', '/export', fn(): ResponseInterface => $this->export($store));
        return $router->dispatch($request);
    }

    /** Calendar programs have no session, the key in the address stands for the account. */
    private function subscription(string $key, ServerRequestInterface $request): ResponseInterface
    {
        $id = $this->app->calendars->accountOf($key) ?? throw new HttpError(404, 'calendar.missing');
        return $this->calendar($this->app->store($id), $request);
    }

    private function calendar(Sqlite $store, ServerRequestInterface $request): ResponseInterface
    {
        $today = $this->app->today();
        return CalendarFile::response($store->views->calendar($today), $today, ($request->getQueryParams()['lang'] ?? '') === 'en' ? 'en' : 'de');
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
