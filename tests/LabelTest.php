<?php
declare(strict_types=1);

use PHPUnit\Framework\Attributes\{DataProvider, Group};
use PHPUnit\Framework\TestCase;
use SubsMan\Domain\ValueObject\Day;
use SubsMan\Infrastructure\Sqlite;
use SubsMan\Presentation\Http\HttpError;
use SubsMan\Tests\Api;

#[Group('classic')]
final class LabelTest extends TestCase
{
    /** One white pixel. */
    private const string PNG = 'data:image/png;base64,iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mP8/5+hHgAHggJ/PchI7wAAAABJRU5ErkJggg==';
    private Sqlite $store;
    private Api $api;

    protected function setUp(): void
    {
        $this->store = new Sqlite(':memory:');
        $this->api = new Api($this->store, new Day('2026-03-01'));
    }

    private function rename(string $kind, string $from, string $to): void
    {
        $this->api->call('PUT', 'labels', ['kind' => $kind, 'from' => $from, 'to' => $to]);
    }

    private function failure(callable $request): HttpError
    {
        try { $request(); } catch (Throwable $cause) { return HttpError::fromException($cause); }
        self::fail('Anfrage wurde angenommen.');
    }

    private function labels(): array { return $this->api->call('GET', 'contracts')['labels']; }

    /** @return iterable<array{string}> */
    public static function contractLabels(): iterable { yield ['category']; yield ['profile']; yield ['paymentMethod']; }

    #[DataProvider('contractLabels')]
    public function testRenameChangesOnlyMatchingContractsAndFields(string $kind): void
    {
        $all = ['category' => 'Tippfeler', 'profile' => 'Tippfeler', 'paymentMethod' => 'Tippfeler'];
        $id = $this->api->create(['name' => 'A', 'start' => '2026-01-01', 'minor' => 1] + $all);
        $other = $this->api->create(['name' => 'B', 'start' => '2026-01-01', 'minor' => 1, $kind => 'Andere']);
        $this->rename($kind, 'Tippfeler', 'Tippfehler');
        $changed = $this->api->call('GET', "contracts/$id");
        self::assertEquals([$kind => 'Tippfehler'] + $all, array_intersect_key($changed, $all));
        self::assertSame(2, $changed['revision']);
        self::assertSame(['Andere', 1], [$this->api->call('GET', "contracts/$other")[$kind], $this->api->call('GET', "contracts/$other")['revision']]);
    }

    public function testRenamingToTheSameNameKeepsTheRevision(): void
    {
        $id = $this->api->create(['name' => 'A', 'start' => '2026-01-01', 'minor' => 1, 'category' => 'Medien']);
        $this->rename('category', 'Medien', 'Medien');
        self::assertSame(1, $this->api->call('GET', "contracts/$id")['revision']);
    }

    public function testProviderIsRenamedInAllPeriodsAndMergesWithExistingName(): void
    {
        $id = $this->api->create(['name' => 'A', 'start' => '2025-01-01', 'minor' => 1, 'provider' => 'Netz']);
        $this->api->call('POST', "contracts/$id/terms", ['revision' => 1, 'from' => '2026-01-01', 'minor' => 2, 'provider' => 'Netz AG']);
        $this->rename('provider', 'Netz', 'Netz AG');
        self::assertSame(['Netz AG', 'Netz AG'], array_column($this->api->call('GET', "contracts/$id")['terms'], 'provider'));
        self::assertSame([['kind' => 'provider', 'name' => 'Netz AG', 'contracts' => 1]], $this->labels());
        self::assertSame(3, $this->api->call('GET', "contracts/$id")['revision']);
    }

    public function testFormOpenedBeforeTheRenameCannotRestoreTheOldName(): void
    {
        $id = $this->api->create(['name' => 'A', 'start' => '2026-01-01', 'minor' => 1, 'category' => 'Medein']);
        $this->rename('category', 'Medein', 'Medien');
        $error = $this->failure(fn() => $this->api->call('PUT', "contracts/$id", ['revision' => 1, 'name' => 'A', 'category' => 'Medein']));
        self::assertSame('contract.stale', $error->key);
    }

    public function testInvalidRenamesAreRejected(): void
    {
        $this->api->create(['name' => 'A', 'start' => '2026-01-01', 'minor' => 1, 'category' => 'Medien']);
        self::assertSame('category', $this->failure(fn() => $this->rename('category', 'Medien', ' '))->field);
        self::assertSame('category', $this->failure(fn() => $this->rename('category', 'Medien', str_repeat('ä', 81)))->field);
        self::assertSame('from', $this->failure(fn() => $this->rename('category', '', 'Neu'))->field);
        self::assertSame('kind', $this->failure(fn() => $this->rename('name', 'A', 'B'))->field);
        $longest = str_repeat('ä', 80);
        $this->rename('category', 'Medien', $longest);
        $this->rename('category', $longest, $longest);
        self::assertSame($longest, $this->api->call('GET', 'contracts')['contracts'][0]['category']);
        self::assertSame('label.missing', $this->failure(fn() => $this->rename('category', 'Unbekannt', 'Neu'))->key);
    }

    public function testAppearanceFollowsTheProfileAndTheTargetWinsWhenMerging(): void
    {
        foreach (['Erika', 'Max'] as $name) { $this->api->create(['name' => $name, 'start' => '2026-01-01', 'minor' => 1, 'profile' => $name]); }
        $this->api->call('PUT', 'profiles', ['name' => 'Erika', 'color' => '#AA0000', 'image' => self::PNG]);
        $this->rename('profile', 'Erika', 'Familie');
        $moved = ['name' => 'Familie', 'color' => '#aa0000', 'image' => self::PNG];
        self::assertSame([$moved], $this->api->call('GET', 'contracts')['profiles']);
        $this->api->call('PUT', 'profiles', ['name' => 'Max', 'color' => '#00aa00']);
        $this->rename('profile', 'Max', 'Familie');
        self::assertSame([$moved], $this->api->call('GET', 'contracts')['profiles']);
    }

    public function testIconFollowsTheRenamedEntryOfItsKindAndCanBeRemoved(): void
    {
        $this->api->create(['name' => 'A', 'start' => '2026-01-01', 'minor' => 1, 'category' => 'Bank', 'paymentMethod' => 'Bank']);
        foreach (['category', 'paymentMethod'] as $kind) { $this->api->call('PUT', 'icons', ['kind' => $kind, 'name' => 'Bank', 'icon' => 'bank']); }
        $this->rename('paymentMethod', 'Bank', 'Lastschrift');
        $category = ['kind' => 'category', 'name' => 'Bank', 'icon' => 'bank'];
        self::assertSame([$category, ['kind' => 'paymentMethod', 'name' => 'Lastschrift', 'icon' => 'bank']], $this->api->call('GET', 'contracts')['icons']);
        $this->api->call('PUT', 'icons', ['kind' => 'paymentMethod', 'name' => 'Lastschrift', 'icon' => '']);
        self::assertSame([$category], $this->api->call('GET', 'contracts')['icons']);
    }

    public function testEntriesExistWithoutContractsAndCanBeRenamed(): void
    {
        $this->api->call('POST', 'labels', ['kind' => 'category', 'name' => 'Medien']);
        self::assertSame([['kind' => 'category', 'name' => 'Medien', 'contracts' => 0]], $this->labels());
        self::assertSame('label.taken', $this->failure(fn() => $this->api->call('POST', 'labels', ['kind' => 'category', 'name' => 'Medien']))->key);
        self::assertSame('category', $this->failure(fn() => $this->api->call('POST', 'labels', ['kind' => 'category', 'name' => ' ']))->field);
        $this->rename('category', 'Medien', 'Presse');
        self::assertSame(['Presse'], array_column($this->labels(), 'name'));
    }

    public function testEntryStaysWhenItsLastContractIsDeleted(): void
    {
        $id = $this->api->create(['name' => 'A', 'start' => '2026-01-01', 'minor' => 1, 'category' => 'Medien']);
        $this->api->call('DELETE', "contracts/$id", ['revision' => 1]);
        self::assertSame([['kind' => 'category', 'name' => 'Medien', 'contracts' => 0]], $this->labels());
    }

    #[DataProvider('contractLabels')]
    public function testDeletedEntryClearsOnlyItsFieldAndItsAppearance(string $kind): void
    {
        $all = ['category' => 'Alt', 'profile' => 'Alt', 'paymentMethod' => 'Alt'];
        $id = $this->api->create(['name' => 'A', 'start' => '2026-01-01', 'minor' => 1] + $all);
        $this->api->call('PUT', 'profiles', ['name' => 'Alt', 'color' => '#aa0000']);
        foreach (['category', 'paymentMethod'] as $with) { $this->api->call('PUT', 'icons', ['kind' => $with, 'name' => 'Alt', 'icon' => 'bank']); }
        $this->api->call('DELETE', 'labels', ['kind' => $kind, 'name' => 'Alt']);
        $contract = $this->api->call('GET', "contracts/$id");
        self::assertEquals([$kind => ''] + $all, array_intersect_key($contract, $all));
        self::assertSame(2, $contract['revision']);
        $overview = $this->api->call('GET', 'contracts');
        self::assertNotContains($kind, [...array_column($overview['labels'], 'kind'), ...array_column($overview['icons'], 'kind')]);
        self::assertCount($kind === 'profile' ? 0 : 1, $overview['profiles']);
        self::assertSame('label.missing', $this->failure(fn() => $this->api->call('DELETE', 'labels', ['kind' => $kind, 'name' => 'Alt']))->key);
    }

    public function testDeletedProviderIsClearedInAllPeriodsAndCountedOncePerContract(): void
    {
        $id = $this->api->create(['name' => 'A', 'start' => '2025-01-01', 'minor' => 1, 'provider' => 'Netz']);
        $this->api->call('POST', "contracts/$id/terms", ['revision' => 1, 'from' => '2026-01-01', 'minor' => 2, 'provider' => 'Netz']);
        self::assertSame([['kind' => 'provider', 'name' => 'Netz', 'contracts' => 1]], $this->labels());
        $this->api->call('DELETE', 'labels', ['kind' => 'provider', 'name' => 'Netz']);
        self::assertSame(['', ''], array_column($this->api->call('GET', "contracts/$id")['terms'], 'provider'));
        self::assertSame(3, $this->api->call('GET', "contracts/$id")['revision']);
    }

    private function tagged(string $name, array $tags): string
    {
        return $this->api->create(['name' => $name, 'start' => '2026-01-01', 'minor' => 1, 'tags' => $tags]);
    }

    /** @return array{list<string>, int} tags and revision */
    private function tags(string $id): array
    {
        $contract = $this->api->call('GET', "contracts/$id");
        return [$contract['tags'], $contract['revision']];
    }

    public function testTagsAreStoredOnceInOrderAndReplacedWithTheContract(): void
    {
        $id = $this->tagged('A', ['Urlaub', ' arbeit ', 'Urlaub']);
        self::assertSame([['arbeit', 'Urlaub'], 1], $this->tags($id));
        self::assertSame([['tag', 'Urlaub', 1], ['tag', 'arbeit', 1]], array_map(array_values(...), $this->labels()));
        $this->api->call('PUT', "contracts/$id", ['revision' => 1, 'name' => 'A', 'tags' => ['Neu']]);
        self::assertSame([['Neu'], 2], $this->tags($id));
        $this->api->call('PUT', "contracts/$id", ['revision' => 2, 'name' => 'A']);
        self::assertSame([[], 3], $this->tags($id));
        foreach (['Urlaub', ['a', 1]] as $tags) {
            self::assertSame('tags', $this->failure(fn() => $this->api->create(['name' => 'B', 'start' => '2026-01-01', 'minor' => 1, 'tags' => $tags]))->field);
        }
    }

    public function testRenamedTagMergesAndDeletedTagLeavesTheOthers(): void
    {
        [$both, $one, $none] = [$this->tagged('A', ['Alt', 'Neu']), $this->tagged('B', ['Alt', 'Rest']), $this->tagged('C', ['Rest'])];
        $this->rename('tag', 'Alt', 'Neu');
        self::assertSame([[['Neu'], 2], [['Neu', 'Rest'], 2], [['Rest'], 1]], [$this->tags($both), $this->tags($one), $this->tags($none)]);
        $this->api->call('DELETE', 'labels', ['kind' => 'tag', 'name' => 'Neu']);
        self::assertSame([[[], 3], [['Rest'], 3], [['Rest'], 1]], [$this->tags($both), $this->tags($one), $this->tags($none)]);
        self::assertSame(['Rest'], array_column($this->labels(), 'name'));
    }

    public function testDeletedContractTakesItsTagsAlong(): void
    {
        $id = $this->tagged('A', ['Alt']);
        $this->api->call('DELETE', "contracts/$id", ['revision' => 1]);
        self::assertSame([['kind' => 'tag', 'name' => 'Alt', 'contracts' => 0]], $this->labels());
    }

    public function testLogoFollowsTheProviderAndTheTargetWinsWhenMerging(): void
    {
        foreach (['Netz', 'Strom'] as $name) { $this->api->create(['name' => $name, 'start' => '2026-01-01', 'minor' => 1, 'provider' => $name]); }
        $logos = fn(): array => $this->api->call('GET', 'contracts')['logos'];
        $this->api->call('PUT', 'logos', ['name' => 'Netz', 'image' => self::PNG]);
        $this->rename('provider', 'Netz', 'Netz AG');
        self::assertSame([['name' => 'Netz AG', 'image' => self::PNG]], $logos());
        $this->api->call('PUT', 'logos', ['name' => 'Strom', 'image' => self::PNG]);
        $this->rename('provider', 'Strom', 'Netz AG');
        self::assertSame(['Netz AG'], array_column($logos(), 'name'));
        $this->api->call('PUT', 'logos', ['name' => 'Netz AG', 'image' => '']);
        self::assertSame([], $logos());
        $this->api->call('PUT', 'logos', ['name' => 'Netz AG', 'image' => self::PNG]);
        $this->api->call('DELETE', 'labels', ['kind' => 'provider', 'name' => 'Netz AG']);
        self::assertSame([], $logos());
        self::assertSame('image', $this->failure(fn() => $this->api->call('PUT', 'logos', ['name' => 'Netz', 'image' => 'https://example.org/a.png']))->field);
        self::assertSame('provider', $this->failure(fn() => $this->api->call('PUT', 'logos', ['name' => '', 'image' => self::PNG]))->field);
    }

    public function testListLayoutIsStored(): void
    {
        self::assertSame('cards', $this->api->call('GET', 'contracts')['layout']);
        $this->api->call('PUT', 'preferences', ['layout' => 'table']);
        self::assertSame('table', $this->api->call('GET', 'contracts')['layout']);
        self::assertSame('layout', $this->failure(fn() => $this->api->call('PUT', 'preferences', ['layout' => 'tiles']))->field);
    }

    public function testAgendaLayoutIsStoredBesideTheListLayout(): void
    {
        self::assertSame('list', $this->api->call('GET', 'contracts')['agendaLayout']);
        $this->api->call('PUT', 'preferences', ['agendaLayout' => 'calendar']);
        $overview = $this->api->call('GET', 'contracts');
        self::assertSame(['calendar', 'cards'], [$overview['agendaLayout'], $overview['layout']]);
        self::assertSame('agendaLayout', $this->failure(fn() => $this->api->call('PUT', 'preferences', ['agendaLayout' => 'week']))->field);
    }

    public function testDesignIsStoredBesideTheLayout(): void
    {
        self::assertNull($this->store->preferences->design());
        $this->api->call('PUT', 'preferences', ['layout' => 'table']);
        $this->api->call('PUT', 'preferences', ['design' => 'forest']);
        self::assertSame(['forest', 'table'], [$this->store->preferences->design()?->name, $this->api->call('GET', 'contracts')['layout']]);
        foreach (['../forest', 'a"]', str_repeat('a', 41)] as $name) {
            self::assertSame('design', $this->failure(fn() => $this->api->call('PUT', 'preferences', ['design' => $name]))->field);
        }
        self::assertSame('layout', $this->failure(fn() => $this->api->call('PUT', 'preferences'))->field);
        self::assertSame('forest', $this->store->preferences->design()?->name);
    }

    public function testInvalidIconsAreRejected(): void
    {
        $valid = ['kind' => 'category', 'name' => 'Medien', 'icon' => 'bank'];
        foreach ([['icon', '../bank', 'icon'], ['kind', 'provider', 'kind'], ['name', '', 'category']] as [$key, $value, $field]) {
            self::assertSame($field, $this->failure(fn() => $this->api->call('PUT', 'icons', [$key => $value] + $valid))->field);
        }
    }

    /** @return iterable<string, array{string, string}> */
    public static function invalidAppearance(): iterable
    {
        yield 'css in color' => ['color', 'red;}'];
        yield 'svg with script' => ['image', 'data:image/svg+xml;base64,' . base64_encode('<svg onload="alert(1)"/>')];
        yield 'remote image' => ['image', 'https://example.org/a.png'];
        yield 'text as png' => ['image', 'data:image/png;base64,' . base64_encode('no image')];
        yield 'wrong type' => ['image', str_replace('png', 'jpeg', self::PNG)];
        yield 'too large' => ['image', 'data:image/png;base64,' . str_repeat('A', 24000)];
        yield 'no name' => ['profile', ''];
    }

    #[DataProvider('invalidAppearance')]
    public function testInvalidAppearanceIsRejected(string $field, string $value): void
    {
        $body = [$field === 'profile' ? 'name' : $field => $value] + ['name' => 'Erika', 'color' => '#aa0000', 'image' => ''];
        self::assertSame($field, $this->failure(fn() => $this->api->call('PUT', 'profiles', $body))->field);
        self::assertSame([], $this->api->call('GET', 'contracts')['profiles']);
    }
}
