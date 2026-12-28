<?php
declare(strict_types=1);
namespace SubsMan\Application\Calendar;

use SubsMan\Application\Port\CalendarKeyRepository;

/** Read access to the dates of one account for calendar programs, which cannot sign in. */
final readonly class CalendarAccess
{
    public function __construct(private CalendarKeyRepository $keys) {}

    /** Returns the new key once. An earlier key stops working. */
    public function open(string $accountId): string
    {
        $key = bin2hex(random_bytes(32));
        $this->keys->save($accountId, self::hash($key));
        return $key;
    }

    public function close(string $accountId): void { $this->keys->save($accountId, null); }

    public function isOpen(string $accountId): bool { return $this->keys->has($accountId); }

    public function accountOf(string $key): ?string
    {
        return preg_match('/\A[a-f0-9]{64}\z/', $key) ? $this->keys->accountOf(self::hash($key)) : null;
    }

    private static function hash(string $key): string { return hash('sha256', $key); }
}
