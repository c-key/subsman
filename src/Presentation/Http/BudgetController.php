<?php
declare(strict_types=1);
namespace SubsMan\Presentation\Http;

use Psr\Http\Message\{ResponseInterface, ServerRequestInterface};
use SubsMan\Application\Budget\Budget;
use SubsMan\Application\Exception\LabelMissing;
use SubsMan\Application\Port\BudgetRepository;
use SubsMan\Domain\Exception\InvalidValue;
use SubsMan\Domain\ValueObject\Money;

final readonly class BudgetController
{
    public function __construct(private BudgetRepository $budgets) {}

    public function save(ServerRequestInterface $request): ResponseInterface
    {
        $in = Input::from($request);
        $limit = new Money($in->integer('minor') ?? throw new InvalidValue('minor'), $in->text('currency'));
        if (!$this->budgets->save(new Budget($in->text('category', ''), $limit))) { throw new LabelMissing('Kategorie nicht mehr vorhanden.'); }
        return JsonResponse::ok();
    }

    public function remove(ServerRequestInterface $request): ResponseInterface
    {
        $in = Input::from($request);
        $this->budgets->remove($in->text('category', ''), $in->text('currency'));
        return JsonResponse::ok();
    }

    /** @return list<array{category: string, currency: string, minor: int}> */
    public static function output(BudgetRepository $budgets): array
    {
        return array_map(static fn(Budget $b): array => [
            'category' => $b->category, 'currency' => $b->limit->currency, 'minor' => $b->limit->minor,
        ], $budgets->all());
    }
}
