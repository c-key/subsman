<?php
declare(strict_types=1);
namespace SubsMan\Presentation\Http;

use League\Route\Router;
use SubsMan\Application\Port\{BudgetRepository, ContractRepository, LabelRepository, PaymentRepository, PreferenceRepository, RateRepository, TemplateRepository};
use SubsMan\Application\Query\{ContractViews, CostViews, MonthView};
use SubsMan\Domain\ValueObject\Day;

/** Routes for the data of one signed-in account. */
final class ApiRoutes
{
    private const string CONTRACT = '/contracts/{id:[a-f0-9]{32}}';

    public static function router(
        ContractRepository $contracts,
        PaymentRepository $payments,
        LabelRepository $labels,
        PreferenceRepository $preferences,
        TemplateRepository $templates,
        BudgetRepository $budgets,
        ContractViews $views,
        CostViews $costs,
        MonthView $month,
        RateRepository $rates,
        Day $today,
    ): Router
    {
        $contract = new ContractController($contracts, $payments, $labels, $preferences, $templates, $budgets, $views, $rates, $today);
        $cancellation = new CancellationController($contracts, $today);
        $payment = new PaymentController($contracts, $payments, $today);
        $label = new LabelController($labels);
        $budget = new BudgetController($budgets);
        $template = new TemplateController($templates);
        $router = new Router();
        $router->map('GET', '/contracts', $contract->index(...));
        $router->map('POST', '/contracts', $contract->create(...));
        $router->map('GET', self::CONTRACT, $contract->show(...));
        $router->map('PUT', self::CONTRACT, $contract->update(...));
        $router->map('DELETE', self::CONTRACT, $contract->delete(...));
        $router->map('PUT', self::CONTRACT . '/cancellation', $cancellation->record(...));
        $router->map('DELETE', self::CONTRACT . '/cancellation', $cancellation->withdraw(...));
        $router->map('POST', self::CONTRACT . '/suspend', $contract->suspend(...));
        $router->map('POST', self::CONTRACT . '/resume', $contract->resume(...));
        $router->map(['POST', 'PUT'], self::CONTRACT . '/terms', $contract->changeTerms(...));
        $router->map('DELETE', self::CONTRACT . '/terms', $contract->withdrawTerms(...));
        $router->map('PUT', self::CONTRACT . '/payments', $payment->record(...));
        $router->map('DELETE', self::CONTRACT . '/payments', $payment->reopen(...));
        $router->map('POST', '/labels', $label->add(...));
        $router->map('DELETE', '/labels', $label->remove(...));
        $router->map('PUT', '/labels', $label->rename(...));
        $router->map('PUT', '/icons', $label->saveIcon(...));
        $router->map('PUT', '/profiles', $label->saveProfile(...));
        $router->map('PUT', '/logos', $label->saveLogo(...));
        $router->map('PUT', '/templates', $template->save(...));
        $router->map('DELETE', '/templates', $template->remove(...));
        $router->map('PUT', '/preferences', (new PreferenceController($preferences))->save(...));
        $router->map('PUT', '/budgets', $budget->save(...));
        $router->map('DELETE', '/budgets', $budget->remove(...));
        $router->map('GET', '/statistics/{from:[0-9]{4}-[0-9]{2}}/{to:[0-9]{4}-[0-9]{2}}', (new CostController($costs, $rates))->show(...));
        $router->map('GET', '/agenda/{month:[0-9]{4}-[0-9]{2}}', (new AgendaController($month, $today))->month(...));
        return $router;
    }
}
