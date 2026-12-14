<?php
declare(strict_types=1);
namespace SubsMan\Presentation\Http;

use SubsMan\Application\Contract\WithdrawTermsChange\{WithdrawTermsChangeCommand, WithdrawTermsChangeHandler};
use SubsMan\Application\Exception\{Conflict, NotFound};
use SubsMan\Application\UseCase\SaveContract;
use SubsMan\Domain\ValueObject\Day;
use SubsMan\Application\Port\{ContractRepository, ContractReadModel};

final readonly class ContractController
{
    public function __construct(private ContractRepository $store, private ContractReadModel $views, private Day $today) {}

    public function dispatch(Request $request): array
    {
        $save = new SaveContract($this->store);
        $data = $request->data;
        if ($request->route === 'contracts') {
            return match ($request->method) {
                'GET' => ['today'=>$this->today->value, 'contracts'=>$this->views->overview($this->today), 'upcoming'=>$this->views->agenda($this->today)],
                'POST' => ['id'=>$save->create($data)],
                default => throw new HttpError(405, 'request.method'),
            };
        }
        if (!preg_match('~\Acontracts/([a-f0-9]{32})(/terms)?\z~', $request->route, $match)) {
            throw new HttpError(404, 'request.route');
        }
        $id = $match[1];
        if (isset($match[2])) {
            match ($request->method) {
                'DELETE' => $this->withdraw($id, $data),
                'PUT', 'POST' => $save->changeTerms($id, $data, $request->method === 'PUT'),
                default => throw new HttpError(405, 'request.method'),
            };
        } elseif ($request->method === 'GET') {
            return $this->details($id);
        } elseif ($request->method === 'PUT') {
            $save->update($id, $data);
        } else {
            throw new HttpError(405, 'request.method');
        }
        return ['ok'=>true];
    }

    private function withdraw(string $id, array $data): void
    {
        if (!is_int($data['revision'] ?? null)) { throw new Conflict('Revision fehlt.'); }
        if (!is_string($data['from'] ?? null)) { throw new \InvalidArgumentException('Datum fehlt.'); }
        $command = new WithdrawTermsChangeCommand($id, $data['revision'], new Day(trim($data['from'])));
        (new WithdrawTermsChangeHandler($this->store, $this->today))->handle($command);
    }

    private function details(string $id): array
    {
        $c = $this->store->get($id) ?? throw new NotFound('Vertrag nicht gefunden.');
        return [
            'id'=>$c->id, 'name'=>$c->name, 'start'=>$c->start->value,
            'payment'=>$c->payment?->value, 'paymentMonths'=>$c->paymentMonths,
            'renewal'=>$c->renewal?->value, 'cancelBy'=>$c->cancelBy?->value,
            'ends'=>$c->ends?->value, 'leadDays'=>$c->leadDays, 'revision'=>$c->revision,
            'nextPayment'=>$c->nextPayment($this->today)?->value,
            'terms'=>array_map(static fn ($t)=>[
                'from'=>$t->from->value, 'minor'=>$t->price->minor, 'currency'=>$t->price->currency,
                'tier'=>$t->tier, 'description'=>$t->description, 'decision'=>$t->decision?->value,
            ], $c->conditions()),
        ];
    }
}
