<?php
declare(strict_types=1);
namespace SubsMan\Presentation\Http;

use Psr\Http\Message\{ResponseInterface, ServerRequestInterface};
use SubsMan\Application\Query\MonthView;
use SubsMan\Domain\ValueObject\Day;

final readonly class AgendaController
{
    public function __construct(private MonthView $month, private Day $today) {}

    /** @param array<string, string> $args */
    public function month(ServerRequestInterface $request, array $args): ResponseInterface
    {
        $from = MonthInput::firstDay($args['month'], 'agenda.month');
        return JsonResponse::of(['month' => $args['month'], 'events' => $this->month->events($from, $from->plusMonths(1)->minus(1), $this->today)]);
    }
}
