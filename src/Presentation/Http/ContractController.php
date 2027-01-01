<?php
declare(strict_types=1);
namespace SubsMan\Presentation\Http;

use Psr\Http\Message\{ResponseInterface, ServerRequestInterface};
use SubsMan\Application\Contract\ChangeSuspension\{ChangeSuspensionCommand, ChangeSuspensionHandler};
use SubsMan\Application\Contract\ChangeTerms\{ChangeTermsCommand, ChangeTermsHandler};
use SubsMan\Application\Contract\CreateContract\{CreateContractCommand, CreateContractHandler};
use SubsMan\Application\Contract\DeleteContract\{DeleteContractCommand, DeleteContractHandler};
use SubsMan\Application\Contract\PaymentLedger;
use SubsMan\Application\Contract\UpdateContract\{UpdateContractCommand, UpdateContractHandler};
use SubsMan\Application\Contract\WithdrawTermsChange\{WithdrawTermsChangeCommand, WithdrawTermsChangeHandler};
use SubsMan\Application\Exception\NotFound;
use SubsMan\Application\Port\{BudgetRepository, ContractRepository, LabelRepository, PaymentRepository, PreferenceRepository, RateRepository, TemplateRepository};
use SubsMan\Application\Query\ContractViews;
use SubsMan\Domain\ValueObject\Day;

final readonly class ContractController
{
    public function __construct(
        private ContractRepository $contracts,
        private PaymentRepository $payments,
        private LabelRepository $labels,
        private PreferenceRepository $preferences,
        private TemplateRepository $templates,
        private BudgetRepository $budgets,
        private ContractViews $views,
        private RateRepository $rates,
        private Day $today,
    ) {}

    public function index(): ResponseInterface
    {
        $latest = $this->rates->latest();
        return JsonResponse::of([
            'today' => $this->today->value,
            'contracts' => $this->views->overview($this->today),
            'layout' => $this->preferences->layout(),
            'agendaLayout' => $this->preferences->agendaLayout(),
            'currency' => $this->preferences->currency()->code,
            'sender' => $this->preferences->sender()->lines,
            'rates' => $latest ? ['day' => $latest->day->value, 'rates' => $latest->rates] : null,
            'budgets' => BudgetController::output($this->budgets),
            'labels' => $this->labels->all(),
            'profiles' => $this->labels->profiles(),
            'icons' => $this->labels->icons(),
            'logos' => $this->labels->logos(),
            'templates' => TemplateController::output($this->templates),
            'upcoming' => $this->views->agenda($this->today),
        ]);
    }

    /** @param array{id: string} $vars */
    public function show(ServerRequestInterface $request, array $vars): ResponseInterface
    {
        $contract = $this->contracts->get($vars['id']) ?? throw new NotFound('Vertrag nicht gefunden.');
        $ledger = new PaymentLedger($contract, $this->payments->of($contract->id), $this->today);
        return JsonResponse::of(ContractOutput::details($contract, $ledger, $this->today));
    }

    public function create(ServerRequestInterface $request): ResponseInterface
    {
        $in = Input::from($request);
        $command = new CreateContractCommand(ContractInput::details($in), ContractInput::terms($in, $in->requiredDay('start')), $in->day('trackedFrom'));
        return JsonResponse::of(['id' => (new CreateContractHandler($this->contracts, $this->today))->handle($command)], 201);
    }

    /** @param array{id: string} $vars */
    public function update(ServerRequestInterface $request, array $vars): ResponseInterface
    {
        $in = Input::from($request);
        (new UpdateContractHandler($this->contracts, $this->payments, $this->today))
            ->handle(new UpdateContractCommand($vars['id'], $in->revision(), ContractInput::details($in), $in->day('trackedFrom')));
        return JsonResponse::ok();
    }

    /** @param array{id: string} $vars */
    public function delete(ServerRequestInterface $request, array $vars): ResponseInterface
    {
        (new DeleteContractHandler($this->contracts))->handle(new DeleteContractCommand($vars['id'], Input::from($request)->revision()));
        return JsonResponse::ok();
    }

    /** @param array{id: string} $vars */
    public function suspend(ServerRequestInterface $request, array $vars): ResponseInterface
    {
        return $this->changeSuspension($request, $vars['id'], true);
    }

    /** @param array{id: string} $vars */
    public function resume(ServerRequestInterface $request, array $vars): ResponseInterface
    {
        return $this->changeSuspension($request, $vars['id'], false);
    }

    /** @param array{id: string} $vars */
    public function changeTerms(ServerRequestInterface $request, array $vars): ResponseInterface
    {
        $in = Input::from($request);
        $terms = ContractInput::terms($in, $in->requiredDay('from'));
        (new ChangeTermsHandler($this->contracts))
            ->handle(new ChangeTermsCommand($vars['id'], $in->revision(), $terms, $request->getMethod() === 'PUT'));
        return JsonResponse::ok();
    }

    /** @param array{id: string} $vars */
    public function withdrawTerms(ServerRequestInterface $request, array $vars): ResponseInterface
    {
        $in = Input::from($request);
        (new WithdrawTermsChangeHandler($this->contracts, $this->today))
            ->handle(new WithdrawTermsChangeCommand($vars['id'], $in->revision(), $in->requiredDay('from')));
        return JsonResponse::ok();
    }

    private function changeSuspension(ServerRequestInterface $request, string $id, bool $suspend): ResponseInterface
    {
        (new ChangeSuspensionHandler($this->contracts, $this->payments, $this->today))
            ->handle(new ChangeSuspensionCommand($id, Input::from($request)->revision(), $suspend));
        return JsonResponse::ok();
    }
}
