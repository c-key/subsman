<?php
declare(strict_types=1);
namespace SubsMan\Infrastructure\Persistence;

use SubsMan\Application\Dto\DayRates;
use SubsMan\Application\Port\RateRepository;
use SubsMan\Domain\ValueObject\Day;

final readonly class SqliteRateRepository implements RateRepository
{
    public function __construct(private SqlStatements $sql) {}

    #[\Override]
    public function save(array $days): void
    {
        $this->sql->transaction(function () use ($days): void {
            $put = $this->sql->prepare('rates/put');
            foreach ($days as $known) { $put->execute(['day' => $known->day->value, 'rates' => json_encode($known->rates, JSON_THROW_ON_ERROR)]); }
        });
    }

    #[\Override]
    public function latest(): ?DayRates
    {
        $row = $this->sql->execute('rates/latest')->fetch();
        return $row ? new DayRates(new Day($row['day']), self::decoded($row['rates'])) : null;
    }

    #[\Override]
    public function on(array $days): array
    {
        $latest = $this->latest()?->day->value ?? '';
        $found = [];
        foreach (array_unique($days) as $day) {
            $rates = $day > $latest ? false : $this->sql->execute('rates/on', [$day])->fetchColumn();
            if ($rates !== false) { $found[$day] = self::decoded((string)$rates); }
        }
        return $found;
    }

    /** @return array<string, string> */
    private static function decoded(string $rates): array { return json_decode($rates, true, flags: JSON_THROW_ON_ERROR); }
}
