<?php
declare(strict_types=1);
namespace SubsMan\Presentation\Http;

use Psr\Http\Message\{ResponseInterface, ServerRequestInterface};
use SubsMan\Application\Query\CostViews;
use SubsMan\Domain\ValueObject\Day;

final readonly class CostController
{
    /** Keeps the calculation and the charts manageable. */
    private const int MAX_MONTHS = 60;

    public function __construct(private CostViews $costs) {}

    /** @param array<string, string> $args months such as 2026-12, both included */
    public function show(ServerRequestInterface $request, array $args): ResponseInterface
    {
        $from = self::firstDay($args['from']);
        $last = self::firstDay($args['to']);
        $end = $last->plusMonths(1);
        if ($last->isBefore($from) || $from->plusMonths(self::MAX_MONTHS)->isBefore($end)) { throw new HttpError(422, 'statistics.period'); }
        $to = $end->minus(1);
        return JsonResponse::of(['from' => $args['from'], 'to' => $args['to'], 'payments' => $this->costs->payments($from, $to), 'trend' => $this->costs->trend($from, $to)]);
    }

    private static function firstDay(string $month): Day
    {
        // The same limits as for dates of contracts.
        if ($month < '1970-01' || $month > '2199-12') { throw new HttpError(422, 'statistics.period'); }
        try {
            return new Day($month . '-01');
        } catch (\InvalidArgumentException) {
            throw new HttpError(422, 'statistics.period');
        }
    }
}
