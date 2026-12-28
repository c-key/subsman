<?php
declare(strict_types=1);
namespace SubsMan\Presentation\Http;

use League\Route\Router;
use SubsMan\Application\Port\{ContractRepository, PaymentRepository};
use SubsMan\Application\Query\ContractViews;
use SubsMan\Domain\ValueObject\Day;

/** Routes for the data of one signed-in account. */
final class ApiRoutes
{
    private const string CONTRACT = '/contracts/{id:[a-f0-9]{32}}';

    public static function router(ContractRepository $contracts, PaymentRepository $payments, ContractViews $views, Day $today): Router
    {
        $contract = new ContractController($contracts, $payments, $views, $today);
        $payment = new PaymentController($contracts, $payments, $today);
        $router = new Router();
        $router->map('GET', '/contracts', $contract->index(...));
        $router->map('POST', '/contracts', $contract->create(...));
        $router->map('GET', self::CONTRACT, $contract->show(...));
        $router->map('PUT', self::CONTRACT, $contract->update(...));
        $router->map('DELETE', self::CONTRACT, $contract->delete(...));
        $router->map('POST', self::CONTRACT . '/suspend', $contract->suspend(...));
        $router->map('POST', self::CONTRACT . '/resume', $contract->resume(...));
        $router->map(['POST', 'PUT'], self::CONTRACT . '/terms', $contract->changeTerms(...));
        $router->map('DELETE', self::CONTRACT . '/terms', $contract->withdrawTerms(...));
        $router->map('PUT', self::CONTRACT . '/payments', $payment->record(...));
        $router->map('DELETE', self::CONTRACT . '/payments', $payment->reopen(...));
        return $router;
    }
}
