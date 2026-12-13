<?php
declare(strict_types=1);
namespace Vertragsplaner\Infrastructure;

use PDO;
use Vertragsplaner\Application\{Conflict, ContractReadModel, ContractRepository, Reminder, ReminderSchedule};
use Vertragsplaner\Domain\{Contract, Day, Money, Terms};

final class Sqlite implements ContractRepository, ContractReadModel, ReminderSchedule
{
    public readonly PDO $db;
    public function __construct(string $file)
    {
        $this->db = new PDO('sqlite:' . $file, options: [PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC]);
        $this->db->exec('PRAGMA foreign_keys=ON; PRAGMA busy_timeout=5000');
        if ((int)$this->db->query('PRAGMA user_version')->fetchColumn() === 0) {
            $this->db->beginTransaction();
            $this->db->exec(file_get_contents(__DIR__ . '/../../sql/contracts.sql'));
            $this->db->exec('PRAGMA user_version=1');
            $this->db->commit();
        }
    }
    public function query(string $sql, array $parameters = []): \PDOStatement
    {
        $q = $this->db->prepare($sql);
        $q->execute($parameters);
        return $q;
    }
    public function get(string $id): ?Contract
    {
        $this->db->beginTransaction();
        try {
            $row = $this->query('SELECT * FROM contracts WHERE id=?', [$id])->fetch();
            if (!$row) { return null; }
            $d = static fn (?string $value) => $value === null ? null : new Day($value);
            $c = new Contract($id, $row['name'], new Day($row['start']), $d($row['payment']), $row['payment_months'], $d($row['renewal']), $d($row['cancel_by']), $d($row['ends']), $row['lead_days'], $row['revision']);
            foreach ($this->query('SELECT * FROM terms WHERE contract_id=? ORDER BY starts', [$id]) as $t) {
                $c->schedule(new Terms(new Day($t['starts']), new Money($t['minor'], $t['currency']), $t['tier'], $t['description'], $d($t['decision'])));
            }
            return $c;
        } finally { $this->db->rollBack(); }
    }
    public function save(Contract $c): void
    {
        $this->db->beginTransaction();
        try {
            $fields = [$c->name, $c->start->value, $c->payment?->value, $c->paymentMonths, $c->renewal?->value, $c->cancelBy?->value, $c->ends?->value, $c->leadDays];
            if ($c->revision === 0) {
                $this->query('INSERT INTO contracts (name,start,payment,payment_months,renewal,cancel_by,ends,lead_days,id,revision) VALUES (?,?,?,?,?,?,?,?,?,1)', [...$fields,$c->id]);
            } elseif ($this->query('UPDATE contracts SET name=?,start=?,payment=?,payment_months=?,renewal=?,cancel_by=?,ends=?,lead_days=?,revision=revision+1 WHERE id=? AND revision=?', [...$fields,$c->id,$c->revision])->rowCount() !== 1) {
                throw new Conflict('Vertrag inzwischen geändert.');
            }
            $this->query('DELETE FROM terms WHERE contract_id=?', [$c->id]);
            foreach ($c->conditions() as $t) {
                $this->query('INSERT INTO terms (contract_id,starts,minor,currency,tier,description,decision) VALUES (?,?,?,?,?,?,?)', [$c->id,$t->from->value,$t->price->minor,$t->price->currency,$t->tier,$t->description,$t->decision?->value]);
            }
            $this->db->commit();
        } catch (\Throwable $e) { $this->db->rollBack(); throw $e; }
    }
    public function reminders(Day $today): iterable
    {
        foreach ($this->agenda($today) as $event) {
            yield new Reminder($event['key'], $event['name'], $event['kind'], new Day($event['date']), new Day($event['notify']));
        }
    }
    public function wasSent(string $key): bool { return (bool)$this->query('SELECT 1 FROM deliveries WHERE event_key=?', [$key])->fetchColumn(); }
    public function markSent(string $key): void { $this->query('INSERT INTO deliveries (event_key,sent_at) VALUES (?,?)', [$key, gmdate(DATE_ATOM)]); }
    public function agenda(Day $today): array
    {
        $events = [];
        foreach ($this->query('SELECT id FROM contracts ORDER BY id')->fetchAll(PDO::FETCH_COLUMN) as $id) {
            $c = $this->get($id);
            if (!$c || ($c->ends && $c->ends->value < $today->value)) { continue; }
            $add = static function (string $kind, ?Day $date, string $suffix = '') use (&$events, $c, $today, $includePast): void {
                if (!$date || (!$includePast && $date->value < $today->value) || ($c->ends && $date->value > $c->ends->value)) { return; }
                $events[] = ['id'=>$c->id,'name'=>$c->name,'kind'=>$kind,'date'=>$date->value,'notify'=>$date->minus($c->leadDays)->value,'key'=>implode(':', [$c->id,$kind,$date->value,$suffix])];
            };
            $add('Zahlung', $c->nextPayment($today));
            $add('Kündigungsfrist', $c->cancelBy);
            $add('Verlängerung', $c->renewal);
            foreach ($c->conditions() as $t) {
                if ($t->from->value !== $c->start->value) { $add('Tarifänderung', $t->from); }
                $add('Entscheidungsfrist', $t->decision, $t->from->value);
            }
        }
        usort($events, static fn(array $a, array $b) => [$a['date'],$a['key']] <=> [$b['date'],$b['key']]);
        return $events;
    }
    public function overview(Day $today): array
    {
        return $this->query('SELECT c.id,c.name,c.start,c.ends,c.cancel_by,c.renewal,t.minor,t.currency,t.tier FROM contracts c LEFT JOIN terms t ON t.contract_id=c.id AND t.starts=(SELECT MAX(starts) FROM terms WHERE contract_id=c.id AND starts<=?) AND (c.ends IS NULL OR c.ends>=?) ORDER BY c.name COLLATE NOCASE,c.id', [$today->value,$today->value])->fetchAll();
    }
}
