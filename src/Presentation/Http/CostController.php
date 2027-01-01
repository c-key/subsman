<?php
declare(strict_types=1);
namespace SubsMan\Presentation\Http;

use Psr\Http\Message\{ResponseInterface, ServerRequestInterface};
use SubsMan\Application\Port\RateRepository;
use SubsMan\Application\Query\CostViews;

final readonly class CostController
{
    /** Keeps the calculation and the charts manageable. */
    private const int MAX_MONTHS = 60;

    public function __construct(private CostViews $costs, private RateRepository $rates) {}

    /** @param array<string, string> $args months such as 2026-12, both included */
    public function show(ServerRequestInterface $request, array $args): ResponseInterface
    {
        $from = MonthInput::firstDay($args['from'], 'statistics.period');
        $last = MonthInput::firstDay($args['to'], 'statistics.period');
        $end = $last->plusMonths(1);
        if ($last->isBefore($from) || $from->plusMonths(self::MAX_MONTHS)->isBefore($end)) { throw new HttpError(422, 'statistics.period'); }
        $to = $end->minus(1);
        $payments = $this->costs->payments($from, $to);
        $trend = $this->costs->trend($from, $to);
        return JsonResponse::of([
            'from' => $args['from'], 'to' => $args['to'], 'payments' => $payments, 'trend' => $trend,
            // Without the cast an empty result would become a list.
            'rates' => (object)$this->rates->on([...array_column($payments, 'day'), ...array_column($trend, 'day')]),
        ]);
    }
}
