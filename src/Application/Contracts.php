<?php
declare(strict_types=1);
namespace Vertragsplaner\Application;

use Vertragsplaner\Domain\{Contract, Day, Money, Terms};

interface ContractRepository
{
    public function get(string $id): ?Contract;
    public function save(Contract $contract): void;
}

interface ContractReadModel
{
    public function overview(Day $today): array;
}

final class Conflict extends \RuntimeException {}
final class NotFound extends \RuntimeException {}

final readonly class SaveContract
{
    public function __construct(private ContractRepository $repository) {}

    public function create(array $data): string
    {
        $id = bin2hex(random_bytes(16));
        $contract = $this->build($id, $data, 0);
        $contract->schedule(self::terms($data, $contract->start));
        $this->repository->save($contract);
        return $id;
    }

    public function update(string $id, array $data): void
    {
        $current = $this->load($id, $data);
        $data['start'] = $current->start->value;
        $contract = $this->build($id, $data, $current->revision);
        foreach ($current->conditions() as $terms) { $contract->schedule($terms); }
        $this->repository->save($contract);
    }

    public function changeTerms(string $id, array $data, bool $correct): void
    {
        $contract = $this->load($id, $data);
        $contract->schedule(self::terms($data, new Day(self::text($data, 'from'))), $correct);
        $this->repository->save($contract);
    }

    public function withdrawTerms(string $id, array $data, Day $today): void
    {
        $contract = $this->load($id, $data);
        $contract->withdrawScheduledTerms(new Day(self::text($data, 'from')), $today);
        $this->repository->save($contract);
    }

    private function load(string $id, array $data): Contract
    {
        $contract = $this->repository->get($id) ?? throw new NotFound('Vertrag nicht gefunden.');
        if (($data['revision'] ?? null) !== $contract->revision) { throw new Conflict('Vertrag inzwischen geändert. Bitte neu laden.'); }
        return $contract;
    }

    private function build(string $id, array $d, int $revision): Contract
    {
        return new Contract($id, self::text($d, 'name'), new Day(self::text($d, 'start')), self::day($d, 'payment'), self::integer($d, 'paymentMonths'), self::day($d, 'renewal'), self::day($d, 'cancelBy'), self::day($d, 'ends'), self::integer($d, 'leadDays') ?? 14, $revision);
    }

    private static function terms(array $d, Day $from): Terms
    {
        return new Terms($from, new Money(self::integer($d, 'minor') ?? throw new \InvalidArgumentException('Betrag fehlt.'), self::text($d, 'currency', 'EUR')), self::text($d, 'tier', ''), self::text($d, 'description', ''), self::day($d, 'decision'));
    }
    private static function text(array $d, string $key, ?string $default = null): string
    {
        $value = $d[$key] ?? $default;
        if (!is_string($value)) { throw new \InvalidArgumentException("Ungültiges Feld: $key"); }
        return trim($value);
    }
    private static function integer(array $d, string $key): ?int
    {
        $value = $d[$key] ?? null;
        if ($value !== null && !is_int($value)) { throw new \InvalidArgumentException("Ungültiges Feld: $key"); }
        return $value;
    }
    private static function day(array $d, string $key): ?Day
    {
        $value = self::text($d, $key, '');
        return $value === '' ? null : new Day($value);
    }
}
