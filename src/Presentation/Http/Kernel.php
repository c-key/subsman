<?php
declare(strict_types=1);
namespace SubsMan\Presentation\Http;

use League\Route\Router;
use Nyholm\Psr7\{Response, Stream};
use Psr\Http\Message\{ResponseInterface, ServerRequestInterface};
use Psr\Http\Server\RequestHandlerInterface;
use SubsMan\Application\Access\Role;
use SubsMan\Application\Account\ChangeAccountHandler;
use SubsMan\Application\Dto\{Account, ReminderRun};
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
        return $this->entrance($action, $session, $request) ?? $this->signedIn($action, $session, $request);
    }

    /** Routes that work without signing in. */
    private function entrance(string $action, Session $session, ServerRequestInterface $request): ?ResponseInterface
    {
        $address = $request->getServerParams()['REMOTE_ADDR'] ?? '';
        if ($action === 'POST /login') {
            $session->login((array)$request->getParsedBody(), $address);
            return JsonResponse::ok();
        }
        if ($action === 'POST /link') {
            $session->limitAttempts($address);
            $link = $this->app->linkService->open(LinkInput::key($request), time());
            return JsonResponse::of(['purpose' => $link->purpose->value, 'name' => $link->name, 'role' => $link->role->value]);
        }
        if ($action === 'POST /redeem') {
            $session->limitAttempts($address);
            $session->renew($this->app->linkService->redeem(LinkInput::redeem($request), time()));
            return JsonResponse::ok();
        }
        return null;
    }

    private function signedIn(string $action, Session $session, ServerRequestInterface $request): ResponseInterface
    {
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
        return $this->accountData($this->app->accounts->get($id) ?? throw new HttpError(401, 'auth.required'), $request);
    }

    private function accountData(Account $account, ServerRequestInterface $request): ResponseInterface
    {
        $id = $account->id;
        $owners = $this->app->shares->owners($id);
        $wanted = $request->getQueryParams()['owner'] ?? $id;
        $shared = $wanted !== $id;
        if ($shared && !array_any($owners, static fn(Account $owner): bool => $owner->id === $wanted)) { throw new HttpError(403, 'access.denied'); }
        if (!RouteAccess::allows($account->role, $request->getMethod(), $request->getUri()->getPath(), $shared)) { throw new HttpError(403, 'access.denied'); }
        $own = $this->app->store($id);
        $store = $shared ? $this->app->store($wanted) : $own;
        // How contracts are shown is a matter of the account that looks at them.
        $router = ApiRoutes::router(
            $store->contracts, $store->payments, $store->labels, $own->preferences, $own->templates, $store->budgets, $store->views, $store->costs, $store->month, $this->app->rates, $this->app->today(),
        );
        $share = new ShareController($account, $this->app->shares, $this->app->accounts);
        $channel = new ChannelController($own->preferences, $this->app->channels());
        $router->map('PUT', '/channel', $channel->change(...));
        $router->map('GET', '/account', fn(): ResponseInterface => JsonResponse::of([
            'username' => $account->username ?? '', 'email' => $account->email, 'role' => $account->role->value, 'calendar' => $this->app->calendars->isOpen($id),
            'design' => $own->preferences->design()->name ?? $this->app->design(), 'shared' => $share->stocks($owners), 'channel' => $channel->current(),
            'reminderRun' => self::reminderRun($this->app->reminderRuns->last(), $account->role),
        ]));
        $router->map('GET', '/calendar', fn(ServerRequestInterface $r): ResponseInterface => $this->calendar($store, $r));
        $router->map('POST', '/calendar', fn(): ResponseInterface => JsonResponse::of(['key' => $this->app->calendars->open($id)], 201));
        $router->map('DELETE', '/calendar', function () use ($id): ResponseInterface {
            $this->app->calendars->close($id);
            return JsonResponse::ok();
        });
        $router->map('GET', '/export', fn(): ResponseInterface => $this->export($store));
        $this->mapAccess($router, $account, $share);
        return $router->dispatch($request);
    }

    /**
     * Everybody may know whether reminders work, the numbers concern all accounts.
     * @return array<string, int|string>|null
     */
    private static function reminderRun(?ReminderRun $run, Role $role): ?array
    {
        if (!$run) { return null; }
        $finished = ['finished' => gmdate('Y-m-d\TH:i:s\Z', $run->finished)];
        return $role === Role::Admin ? [...$finished, 'sent' => $run->sent, 'failed' => $run->failed] : $finished;
    }

    private function mapAccess(Router $router, Account $account, ShareController $share): void
    {
        $router->map('PUT', '/reminders', $share->remind(...));
        $router->map('GET', '/shares', $share->index(...));
        $router->map('POST', '/shares', $share->add(...));
        $router->map('DELETE', '/shares/{id:[a-f0-9]{32}}', $share->remove(...));
        if ($account->role !== Role::Admin) { return; }
        $user = new UserController($account, $this->app->accounts, $this->app->links, $this->app->linkService, $this->app->linkMailer(...), $this->app->removeAccount(...), time());
        $router->map('GET', '/users', $user->index(...));
        $router->map('PUT', '/users/{id:[a-f0-9]{32}}', $user->change(...));
        $router->map('DELETE', '/users/{id:[a-f0-9]{32}}', $user->remove(...));
        $router->map('POST', '/users/{id:[a-f0-9]{32}}/reset', $user->resetPassword(...));
        $router->map('POST', '/invitations', $user->invite(...));
        $router->map('DELETE', '/invitations/{id:[a-f0-9]{64}}', $user->withdraw(...));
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
