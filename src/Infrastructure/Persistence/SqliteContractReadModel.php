<?php
declare(strict_types=1);
namespace SubsMan\Infrastructure\Persistence;

use SubsMan\Application\Port\ContractReadModel;
use SubsMan\Domain\Contract;
use SubsMan\Domain\ValueObject\Day;

final readonly class SqliteContractReadModel implements ContractReadModel
{
    public function __construct(private SqlStatements $sql) {}

    public function overview(Day $today): array
    {
        return $this->sql->execute('contract-overview', ['today'=>$today->value])->fetchAll();
    }

    public function agenda(Day $today): array
    {
        $events = [];
        $contract = null;
        foreach ($this->sql->execute('contracts/agenda', ['today'=>$today->value]) as $row) {
            // Rows are grouped by contract, one row per upcoming change.
            if ($contract?->id !== $row['id']) {
                $contract = ContractMapper::fromRow($row);
                $this->append($events, $contract, $today, 'Zahlung', $contract->nextPayment($today));
                $this->append($events, $contract, $today, 'Kündigungsfrist', $contract->cancelBy);
                $this->append($events, $contract, $today, 'Verlängerung', $contract->renewal);
            }
            if ($row['starts'] === null) { continue; }
            if ($row['starts'] !== $contract->start->value) {
                $this->append($events, $contract, $today, 'Tarifänderung', new Day($row['starts']));
            }
            if ($row['decision'] !== null) {
                $this->append($events, $contract, $today, 'Entscheidungsfrist', new Day($row['decision']), $row['starts']);
            }
        }
        usort($events, static fn(array $a, array $b) => [$a['date'],$a['key']] <=> [$b['date'],$b['key']]);
        return $events;
    }

    private function append(array &$events, Contract $c, Day $today, string $kind, ?Day $date, string $suffix = ''): void
    {
        if (!$date || $date->value < $today->value || ($c->ends && $date->value > $c->ends->value)) { return; }
        $events[] = [
            'id'=>$c->id, 'name'=>$c->name, 'kind'=>$kind, 'date'=>$date->value,
            'notify'=>$date->minus($c->leadDays)->value,
            'key'=>implode(':', [$c->id,$kind,$date->value,$suffix]),
        ];
    }
}
