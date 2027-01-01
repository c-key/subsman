<?php
declare(strict_types=1);

use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\TestCase;
use SubsMan\Application\Calendar\CalendarAccess;
use SubsMan\Application\Dto\Account;
use SubsMan\Domain\ValueObject\Day;
use SubsMan\Infrastructure\Persistence\{ConnectionFactory, SqlStatements, SqliteCalendarKeyRepository, SqliteUserRepository};
use SubsMan\Infrastructure\Sqlite;
use SubsMan\Presentation\Http\CalendarFile;
use SubsMan\Tests\Api;

#[Group('classic')]
final class CalendarTest extends TestCase
{
    public function testKeyOpensOnlyItsAccountUntilItIsReplacedOrClosed(): void
    {
        $db = ConnectionFactory::accounts(':memory:');
        $users = new SqliteUserRepository($db);
        $users->add(new Account('a', 'one@example.org'), 'hash');
        $users->add(new Account('b', 'two@example.org'), 'hash');
        $access = new CalendarAccess(new SqliteCalendarKeyRepository(new SqlStatements($db)));
        self::assertFalse($access->isOpen('a'));
        $old = $access->open('a');
        $other = $access->open('b');
        self::assertSame(['a', 'b'], [$access->accountOf($old), $access->accountOf($other)]);
        self::assertStringNotContainsString($old, serialize($db->query('SELECT * FROM accounts')->fetchAll()));
        $new = $access->open('a');
        self::assertSame([null, 'a'], [$access->accountOf($old), $access->accountOf($new)]);
        $access->close('a');
        self::assertSame([null, 'b', false], [$access->accountOf($new), $access->accountOf($other), $access->isOpen('a')]);
        self::assertNull($access->accountOf(''));
    }

    public function testFileHoldsPaymentsOfAYearAndDeadlinesWithStableIds(): void
    {
        $today = new Day('2026-03-15');
        $store = new Sqlite(':memory:');
        $month = ['count' => 1, 'unit' => 'month'];
        (new Api($store, $today))->create(['name' => 'Strom, Gas; Netz', 'start' => '2026-01-01', 'payment' => '2026-01-31', 'paymentEvery' => $month, 'minor' => 4711,
            'renewal' => '2026-12-31', 'renewalEvery' => ['count' => 1, 'unit' => 'year'], 'notice' => $month]);
        $file = CalendarFile::write($store->views->calendar($today), $today, 'de');
        self::assertSame(12, substr_count($file, 'SUMMARY:Zahlung: Strom\\, Gas\\; Netz'));
        self::assertStringContainsString("DTSTART;VALUE=DATE:20260331\r\nDTEND;VALUE=DATE:20260401\r\n", $file);
        self::assertStringContainsString('SUMMARY:Kündigen bis: Strom', $file);
        self::assertStringNotContainsString('4711', $file);
        self::assertStringContainsString('SUMMARY:Cancel by: Strom', CalendarFile::write($store->views->calendar($today), $today, 'en'));

        $later = new Day('2026-03-20');
        preg_match_all('/^UID:.+$/m', $file, $before);
        preg_match_all('/^UID:.+$/m', CalendarFile::write($store->views->calendar($later), $later, 'de'), $after);
        self::assertSame($before[0], $after[0]);
        self::assertSame($before[0], array_unique($before[0]));
    }

    public function testLongNamesAreFoldedWithoutBreakingCharacters(): void
    {
        $name = str_repeat('ä€', 60);
        $file = CalendarFile::write([['name' => $name, 'kind' => 'Zahlung', 'date' => '2026-01-01', 'key' => 'k']], new Day('2026-01-01'), 'de');
        foreach (explode("\r\n", $file) as $line) {
            self::assertLessThanOrEqual(75, strlen($line));
            self::assertTrue(mb_check_encoding($line, 'UTF-8'));
        }
        self::assertStringContainsString('SUMMARY:Zahlung: ' . $name, str_replace("\r\n ", '', $file));
    }
}
