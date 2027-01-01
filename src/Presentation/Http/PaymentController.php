<?php
declare(strict_types=1);
namespace SubsMan\Presentation\Http;

use Psr\Http\Message\{ResponseInterface, ServerRequestInterface};
use SubsMan\Application\Contract\RecordPayment\{RecordPaymentCommand, RecordPaymentHandler};
use SubsMan\Application\Contract\ReopenPayment\{ReopenPaymentCommand, ReopenPaymentHandler};
use SubsMan\Application\Port\{ContractRepository, PaymentRepository};
use SubsMan\Domain\Exception\InvalidValue;
use SubsMan\Domain\PaymentStatus;
use SubsMan\Domain\ValueObject\Day;

final readonly class PaymentController
{
    public function __construct(private ContractRepository $contracts, private PaymentRepository $payments, private Day $today) {}

    /** @param array{id: string} $vars */
    public function record(ServerRequestInterface $request, array $vars): ResponseInterface
    {
        $in = Input::from($request);
        (new RecordPaymentHandler($this->contracts, $this->payments, $this->today))->handle(new RecordPaymentCommand(
            $vars['id'], $in->revision(), $in->requiredDay('due'),
            PaymentStatus::tryFrom($in->text('status', 'paid')) ?? throw new InvalidValue('status'),
            ContractInput::money($in, 'EUR'), $in->day('coveredUntil'), $in->day('paidOn'), $in->text('note', ''),
        ));
        return JsonResponse::ok();
    }

    /** @param array{id: string} $vars */
    public function reopen(ServerRequestInterface $request, array $vars): ResponseInterface
    {
        $in = Input::from($request);
        (new ReopenPaymentHandler($this->contracts))->handle(new ReopenPaymentCommand($vars['id'], $in->revision(), $in->requiredDay('due')));
        return JsonResponse::ok();
    }
}
