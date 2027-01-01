<?php
declare(strict_types=1);

use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\TestCase;
use SubsMan\Domain\ValueObject\Day;
use SubsMan\Infrastructure\Sqlite;
use SubsMan\Presentation\Http\HttpError;
use SubsMan\Tests\Api;

#[Group('classic')]
final class TemplateTest extends TestCase
{
    private const array MONTH = ['count' => 1, 'unit' => 'month'];
    private const array YEAR = ['count' => 1, 'unit' => 'year'];
    private const array FULL = [
        'paymentEvery' => self::MONTH, 'renewalEvery' => self::YEAR, 'notice' => self::MONTH, 'leadDays' => [30, 7], 'reminders' => false, 'tracking' => 'auto',
        'category' => 'Wohnen', 'profile' => 'Anna', 'paymentMethod' => 'Lastschrift', 'color' => '#aa0000', 'notes' => 'Über die Hausverwaltung', 'link' => 'https://example.org/',
        'tags' => ['Haus', 'Strom'], 'provider' => 'Stadtwerke', 'tier' => 'Basis', 'description' => 'Ökostrom', 'minor' => 4550, 'currency' => 'CHF',
    ];
    private const array CONTRACT = ['name' => 'Strom', 'start' => '2026-01-01', 'minor' => 1, 'payment' => '2026-01-10', 'renewal' => '2027-01-01'];
    private Api $api;

    protected function setUp(): void { $this->api = new Api(new Sqlite(':memory:'), new Day('2026-03-01')); }

    /** Cycles need their first day, so a real contract sends the days as well. */
    private function save(array $fields): void { $this->api->call('PUT', 'templates', $fields + self::CONTRACT); }

    private function templates(): array { return $this->api->call('GET', 'contracts')['templates']; }

    public function testTemplateKeepsEverythingButTheDays(): void
    {
        $this->save(self::FULL + ['ends' => '2028-01-01', 'cancelBy' => '2026-11-15']);
        self::assertSame([['name' => 'Strom'] + self::FULL], $this->templates());
    }

    public function testTemplateIsNoContract(): void
    {
        $this->save(self::FULL);
        $overview = $this->api->call('GET', 'contracts');
        self::assertSame([[], []], [$overview['contracts'], $overview['labels']]);
    }

    public function testSameNameReplacesAndTemplatesAreOrderedByName(): void
    {
        $this->save(['category' => 'Alt']);
        $this->save(['category' => 'Neu']);
        $this->save(['name' => 'abo']);
        self::assertSame([['abo', ''], ['Strom', 'Neu']], array_map(static fn(array $t): array => [$t['name'], $t['category']], $this->templates()));
        $this->api->call('DELETE', 'templates', ['name' => 'Strom']);
        $this->api->call('DELETE', 'templates', ['name' => 'Strom']);
        self::assertSame(['abo'], array_column($this->templates(), 'name'));
    }

    public function testInvalidContractIsNoTemplateEither(): void
    {
        foreach (['name' => '', 'category' => str_repeat('a', 81), 'link' => 'javascript:alert(1)', 'currency' => 'euro'] as $field => $value) {
            try { $this->save([$field => $value]); self::fail("$field wurde angenommen."); }
            catch (Throwable $cause) { self::assertSame(422, HttpError::fromException($cause)->status); }
        }
        self::assertSame([], $this->templates());
    }

    public function testTemplatesFollowRenamedAndDeletedEntries(): void
    {
        $this->save(self::FULL);
        $this->save(['name' => 'Anderer', 'category' => 'Andere', 'tags' => ['Andere']]);
        $this->api->create(self::FULL + self::CONTRACT);
        foreach (['category' => 'Wohnen', 'profile' => 'Anna', 'paymentMethod' => 'Lastschrift', 'provider' => 'Stadtwerke'] as $kind => $name) {
            $this->api->call('PUT', 'labels', ['kind' => $kind, 'from' => $name, 'to' => "$name 2"]);
            self::assertSame(['', "$name 2"], [$kind === 'category' ? '' : $this->templates()[0][$kind], $this->templates()[1][$kind]]);
            $this->api->call('DELETE', 'labels', ['kind' => $kind, 'name' => "$name 2"]);
            self::assertSame('', $this->templates()[1][$kind]);
        }
        $this->api->call('PUT', 'labels', ['kind' => 'tag', 'from' => 'Haus', 'to' => 'Strom']);
        self::assertSame(['Strom'], $this->templates()[1]['tags']);
        $this->api->call('DELETE', 'labels', ['kind' => 'tag', 'name' => 'Strom']);
        self::assertSame([[], ['Andere'], 'Andere'], [$this->templates()[1]['tags'], $this->templates()[0]['tags'], $this->templates()[0]['category']]);
    }
}
