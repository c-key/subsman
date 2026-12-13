<?php
declare(strict_types=1);
namespace SubsMan\Presentation\Http;

use SubsMan\Infrastructure\Installation;

final readonly class Kernel
{
    public function __construct(private Installation $app) {}

    public function run(): void
    {
        $session = new Session($this->app->accounts, (bool)($this->app->config['allow_http_local'] ?? false));
        $session->start();
        $request = Request::capture();
        if ($request->method === 'POST' && $request->route === 'login') {
            $session->login($request->data, $_SERVER['REMOTE_ADDR'] ?? '');
            $this->json(['ok'=>true]);
            return;
        }
        $id = $session->accountId();
        if ($request->method === 'POST' && $request->route === 'logout') {
            $session->logout();
            $this->json(['ok'=>true]);
            return;
        }
        session_write_close();
        $store = $this->app->store($id);
        if ($request->method === 'GET' && $request->route === 'export') {
            $tmp = tempnam($this->app->data, 'snapshot-');
            if ($tmp === false) { throw new \RuntimeException('Exportdatei nicht verfügbar.'); }
            try {
                $store->exportTo($tmp);
                header('Content-Type: application/vnd.sqlite3');
                header('Content-Disposition: attachment; filename="vertraege.sqlite"');
                readfile($tmp);
            } finally { unlink($tmp); }
            return;
        }
        $result = (new ContractController($store->contracts, $store->views, $this->app->today()))->dispatch($request);
        $this->json($result, $request->method === 'POST' && $request->route === 'contracts' ? 201 : 200);
    }

    private function json(array $data, int $status = 200): void
    {
        $body = json_encode($data, JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE);
        http_response_code($status);
        echo $body;
    }
}
