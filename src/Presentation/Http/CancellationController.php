<?php
declare(strict_types=1);
namespace SubsMan\Presentation\Http;

use Psr\Http\Message\{ResponseInterface, ServerRequestInterface};
use SubsMan\Application\Contract\RecordCancellation\{RecordCancellationCommand, RecordCancellationHandler};
use SubsMan\Application\Contract\WithdrawCancellation\{WithdrawCancellationCommand, WithdrawCancellationHandler};
use SubsMan\Application\Port\ContractRepository;
use SubsMan\Domain\ValueObject\{Cancellation, Day};

final readonly class CancellationController
{
    public function __construct(private ContractRepository $contracts, private Day $today) {}

    /** @param array{id: string} $vars */
    public function record(ServerRequestInterface $request, array $vars): ResponseInterface
    {
        $in = Input::from($request);
        $cancellation = new Cancellation($in->requiredDay('sentOn'), $in->day('confirmedOn'));
        (new RecordCancellationHandler($this->contracts, $this->today))
            ->handle(new RecordCancellationCommand($vars['id'], $in->revision(), $cancellation, $in->day('ends')));
        return JsonResponse::ok();
    }

    /** @param array{id: string} $vars */
    public function withdraw(ServerRequestInterface $request, array $vars): ResponseInterface
    {
        (new WithdrawCancellationHandler($this->contracts))->handle(new WithdrawCancellationCommand($vars['id'], Input::from($request)->revision()));
        return JsonResponse::ok();
    }
}
