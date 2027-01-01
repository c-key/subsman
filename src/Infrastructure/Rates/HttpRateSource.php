<?php
declare(strict_types=1);
namespace SubsMan\Infrastructure\Rates;

use SubsMan\Application\Dto\DayRates;
use SubsMan\Application\Port\RateSource;
use SubsMan\Domain\ValueObject\Day;

/** Reads https://github.com/c-key/rates. The request contains nothing but the period. */
final readonly class HttpRateSource implements RateSource
{
    private const int TIMEOUT_SECONDS = 20;
    /** A year of all currencies has about 150 KB. */
    private const int MAX_BYTES = 2 * 1024 * 1024;

    public function __construct(private string $url)
    {
        if (!preg_match('~\A(?:https://[^/?#\s]+|http://(?:localhost|127\.0\.0\.1)(?::\d+)?)(?:/[^?#\s]*)?\z~', $url)) {
            throw new \RuntimeException('rates_url fehlt in der Konfiguration oder beginnt nicht mit https://.');
        }
    }

    /**
     * @psalm-suppress TaintedFile, TaintedSSRF The address comes from the operator's configuration and a Day is always a valid date.
     */
    #[\Override]
    public function fetch(Day $from, Day $to): array
    {
        // For a single day the answer names the requested day instead of the day of the rates, so ask for at least two.
        $url = $this->url . '?date=' . $from->minus(1)->value . '..' . $to->value;
        $context = stream_context_create(['http' => ['timeout' => self::TIMEOUT_SECONDS, 'follow_location' => 0]]);
        $json = @file_get_contents($url, false, $context, 0, self::MAX_BYTES);
        if ($json === false) { throw new \RuntimeException('Der Kursdienst ist nicht erreichbar oder meldet einen Fehler.'); }
        return self::parse($json);
    }

    /** @return list<DayRates> */
    public static function parse(string $json): array
    {
        $data = json_decode($json, true);
        if (!is_array($data) || ($data['base'] ?? null) !== 'EUR' || !is_array($data['rates'] ?? null)) { throw self::unreadable(); }
        $days = [];
        foreach ($data['rates'] as $day => $rates) {
            if (!is_array($rates)) { throw self::unreadable(); }
            try {
                $days[] = new DayRates(new Day((string)$day), self::checked($rates));
            } catch (\InvalidArgumentException) { throw self::unreadable(); }
        }
        return $days;
    }

    /**
     * @param array<array-key, mixed> $rates
     * @return array<string, string>
     */
    private static function checked(array $rates): array
    {
        $checked = [];
        foreach ($rates as $currency => $rate) {
            $valid = is_string($currency) && preg_match('/\A[A-Z]{3}\z/', $currency)
                && is_string($rate) && preg_match('/\A\d{1,9}(?:\.\d{1,9})?\z/', $rate) && (float)$rate > 0;
            if (!$valid) { throw self::unreadable(); }
            $checked[$currency] = $rate;
        }
        return $checked;
    }

    private static function unreadable(): \RuntimeException { return new \RuntimeException('Der Kursdienst liefert keine lesbaren Kurse.'); }
}
