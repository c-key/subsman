<?php
declare(strict_types=1);
namespace SubsMan\Tests;

use Nyholm\Psr7\ServerRequest;
use Psr\Http\Message\ResponseInterface;
use SubsMan\Application\Port\RateRepository;
use SubsMan\Domain\ValueObject\Day;
use SubsMan\Infrastructure\Persistence\{ConnectionFactory, SqlStatements, SqliteRateRepository};
use SubsMan\Infrastructure\Sqlite;
use SubsMan\Presentation\Http\{ApiRoutes, JsonRequest};

/** Sends requests through the real request checks, routes and handlers. */
final class Api
{
    public readonly RateRepository $rates;

    public function __construct(private readonly Sqlite $store, public Day $today)
    {
        $this->rates = new SqliteRateRepository(new SqlStatements(ConnectionFactory::accounts(':memory:')));
    }

    public function send(string $method, string $route, string $raw = '', array $headers = ['Content-Type'=>'application/json', 'X-Vertragsplaner'=>'1']): ResponseInterface
    {
        $request = new ServerRequest($method, 'http://localhost/api/' . $route, $headers, $raw, serverParams: ['SCRIPT_NAME'=>'/api/index.php']);
        return ApiRoutes::router($this->store->contracts, $this->store->payments, $this->store->labels, $this->store->preferences, $this->store->templates, $this->store->budgets, $this->store->views, $this->store->costs, $this->store->month, $this->rates, $this->today)
            ->dispatch(JsonRequest::prepare($request));
    }

    public function call(string $method, string $route, array $body = []): array
    {
        $raw = $method === 'GET' ? '' : json_encode((object)$body, JSON_THROW_ON_ERROR);
        return json_decode((string)$this->send($method, $route, $raw)->getBody(), true, flags: JSON_THROW_ON_ERROR);
    }

    public function create(array $data): string { return $this->call('POST', 'contracts', $data)['id']; }
}
