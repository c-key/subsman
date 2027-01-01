<?php
declare(strict_types=1);

use PHPUnit\Framework\Attributes\{DataProvider, Group, TestWith};
use PHPUnit\Framework\TestCase;
use SubsMan\Application\Access\{AccessRejected, InviteCommand, LinkMailer, LinkService, RedeemCommand, Role};
use SubsMan\Application\Dto\{Account, Mail, Origin};
use SubsMan\Application\Exception\AccountRejected;
use SubsMan\Application\Port\MailSender;
use SubsMan\Domain\Exception\InvalidValue;
use SubsMan\Infrastructure\Persistence\{ConnectionFactory, SqlStatements, SqliteLinkRepository, SqliteShareRepository, SqliteUserRepository};

#[Group('classic')]
final class LinkServiceTest extends TestCase
{
    private const int NOW = 1_800_000_000;
    private const string PASSWORD = 'a-long-password';
    private PDO $db;
    private SqliteUserRepository $users;
    private SqliteShareRepository $shares;
    private SqliteLinkRepository $links;
    private LinkService $service;

    protected function setUp(): void
    {
        $this->db = ConnectionFactory::accounts(':memory:');
        $sql = new SqlStatements($this->db);
        $this->users = new SqliteUserRepository($this->db);
        $this->shares = new SqliteShareRepository($sql);
        $this->links = new SqliteLinkRepository($sql);
        $this->service = new LinkService($this->links, $this->users, $this->shares);
        $this->users->add(new Account('admin', 'admin@example.org', 'Anna'), 'hash');
        $this->users->add(new Account('other', 'other@example.org'), 'hash');
    }

    private function invite(int $days = 1, bool $share = false, Role $role = Role::Editor): string { return $this->service->invite(new InviteCommand('admin', 'Oma', $role, $days, $share), self::NOW); }

    private function works(string $key, int $now = self::NOW): bool
    {
        try { return $this->service->open($key, $now)->name !== ''; } catch (AccessRejected $e) {
            self::assertSame('link.invalid', $e->reason);
            return false;
        }
    }

    private function redeem(string $key, string $email = 'new@example.org', string $password = self::PASSWORD): string
    {
        return $this->service->redeem(new RedeemCommand($key, $email, '', $password), self::NOW);
    }

    /** @return iterable<array{int}> */
    public static function days(): iterable { yield [1]; yield [7]; yield [30]; }

    #[DataProvider('days')]
    public function testInvitationExpiresToTheSecond(int $days): void
    {
        $key = $this->invite($days);
        self::assertTrue($this->works($key, self::NOW + $days * 86400 - 1));
        self::assertFalse($this->works($key, self::NOW + $days * 86400));
        self::assertCount(1, $this->links->invitations(self::NOW + $days * 86400 - 1));
        self::assertSame([], $this->links->invitations(self::NOW + $days * 86400));
    }

    public function testNewAccountsGetAnIdThatNamesTheirFile(): void
    {
        self::assertMatchesRegularExpression('/\A[a-f0-9]{32}\z/', $this->redeem($this->invite()));
    }

    public function testOnlyInvitedAccountsNameAnAdmin(): void
    {
        $id = $this->redeem($this->invite());
        self::assertEquals([$id => new Origin('Anna', self::NOW)], $this->users->origins());
    }

    public function testPasswordLinkGreetsWithTheUsernameOrElseTheAddress(): void
    {
        $names = array_map(fn(Account $account): string => $this->service->open($this->service->reset($account, self::NOW), self::NOW)->name, $this->users->all());
        self::assertEqualsCanonicalizing(['Anna', 'other@example.org'], $names);
    }

    public function testOnlyTheHashIsStoredAndExpiredLinksDisappear(): void
    {
        $key = $this->invite();
        self::assertSame([hash('sha256', $key)], $this->db->query('SELECT hash FROM links')->fetchAll(PDO::FETCH_COLUMN));
        $this->service->invite(new InviteCommand('admin', 'Opa', Role::Editor, 1, false), self::NOW + 86400);
        self::assertSame(['Opa'], $this->db->query('SELECT name FROM links')->fetchAll(PDO::FETCH_COLUMN));
    }

    /** @return iterable<string, array{string, int, string}> */
    public static function invalidInvitations(): iterable
    {
        yield 'no name' => ['', 7, 'name'];
        yield 'name too long' => [str_repeat('ä', 81), 7, 'name'];
        yield 'other duration' => ['Oma', 2, 'days'];
    }

    #[DataProvider('invalidInvitations')]
    public function testInvitationIsChecked(string $name, int $days, string $field): void
    {
        try { new InviteCommand('admin', $name, Role::Viewer, $days, false); self::fail('Einladung angenommen.'); }
        catch (InvalidValue $e) { self::assertSame($field, $e->field); }
        self::assertSame(80, mb_strlen(new InviteCommand('admin', str_repeat('ä', 80), Role::Viewer, 7, false)->name));
    }

    public function testInvitedAccountGetsRoleAndShareOfTheInvitation(): void
    {
        $viewer = $this->redeem($this->invite(share: true, role: Role::Viewer));
        self::assertSame(Role::Viewer, $this->users->get($viewer)?->role);
        self::assertTrue(password_verify(self::PASSWORD, (string)$this->users->credentials($viewer)?->hash));
        self::assertSame(['admin'], array_column($this->shares->owners($viewer), 'id'));
        $editor = $this->redeem($this->invite(), 'second@example.org');
        self::assertSame(Role::Editor, $this->users->get($editor)?->role);
        self::assertSame([], $this->shares->owners($editor));
    }

    public function testRejectedInputLeavesTheLinkValid(): void
    {
        $key = $this->invite(share: true);
        foreach ([['admin@example.org', self::PASSWORD], ['nonsense', self::PASSWORD], ['new@example.org', 'short']] as [$email, $password]) {
            try { $this->redeem($key, $email, $password); self::fail('Eingabe angenommen.'); }
            catch (AccountRejected) { self::assertTrue($this->works($key)); }
        }
        self::assertCount(2, $this->users->all());
        $this->redeem($key);
        self::assertFalse($this->works($key));
    }

    /** Two requests may open the same link before one of them redeems it. */
    public function testLinkIsConsumedOnlyOnce(): void
    {
        $hash = hash('sha256', $this->invite());
        $runs = 0;
        $work = static function () use (&$runs): void { ++$runs; };
        $this->links->consume($hash, $work);
        try { $this->links->consume($hash, $work); self::fail('Link zweimal eingelöst.'); }
        catch (AccessRejected $e) { self::assertSame('link.invalid', $e->reason); }
        self::assertSame(1, $runs);
    }

    public function testInvitationEndsWithTheRightsOfItsAdmin(): void
    {
        $key = $this->invite();
        $this->users->setAccess('other', Role::Admin, false);
        self::assertTrue($this->users->setAccess('admin', Role::Admin, true));
        self::assertFalse($this->works($key));
        self::assertSame([], $this->links->invitations(self::NOW));
        self::assertTrue($this->users->setAccess('admin', Role::Editor, false));
        self::assertFalse($this->works($key));
        self::assertTrue($this->users->setAccess('admin', Role::Admin, false));
        self::assertTrue($this->works($key));
    }

    public function testPasswordLinkChangesOnlyThePassword(): void
    {
        $account = $this->users->get('other');
        self::assertNotNull($account);
        $first = $this->service->reset($account, self::NOW);
        $second = $this->service->reset($account, self::NOW);
        self::assertFalse($this->works($first));
        self::assertTrue($this->works($second, self::NOW + 86399));
        self::assertFalse($this->works($second, self::NOW + 86400));
        self::assertSame([], $this->links->invitations(self::NOW));
        self::assertSame('other', $this->redeem($second, 'ignored@example.org'));
        self::assertEquals($account, $this->users->get('other'));
        self::assertTrue(password_verify(self::PASSWORD, (string)$this->users->credentials('other')?->hash));
        self::assertFalse($this->works($second));
    }

    public function testPasswordLinkEndsWithNewAccountDataOrABlock(): void
    {
        $account = $this->users->get('other');
        self::assertNotNull($account);
        $key = $this->service->reset($account, self::NOW);
        $invitation = $this->invite();
        $this->users->setAccess('other', Role::Editor, true);
        self::assertFalse($this->works($key));
        $this->users->setAccess('other', Role::Editor, false);
        self::assertTrue($this->works($key));
        $this->users->update($account);
        self::assertFalse($this->works($key));
        self::assertTrue($this->works($invitation));
    }

    public function testFailedMailLeavesNoLink(): void
    {
        $account = $this->users->get('other');
        self::assertNotNull($account);
        $mail = $this->createStub(MailSender::class);
        $mail->method('send')->willThrowException(new RuntimeException('offline'));
        try { new LinkMailer($this->service, $this->links, $mail, 'https://example.org')->reset($account, self::NOW); self::fail('Fehler verschluckt.'); }
        catch (AccessRejected $e) { self::assertSame('mail.failed', $e->reason); }
        try { new LinkMailer($this->service, $this->links, $mail, 'https://example.org')->invite(new InviteCommand('admin', 'Oma', Role::Viewer, 7, false), 'oma@example.org', 'Anna', self::NOW); self::fail('Fehler verschluckt.'); }
        catch (AccessRejected $e) { self::assertSame('mail.failed', $e->reason); }
        self::assertSame(0, $this->db->query('SELECT COUNT(*) FROM links')->fetchColumn());
    }

    public function testMailContainsAWorkingLink(): void
    {
        $account = $this->users->get('other');
        self::assertNotNull($account);
        $mail = $this->createMock(MailSender::class);
        $mail->expects(self::once())->method('send')->with('other@example.org', self::callback(function (Mail $mail): bool {
            self::assertSame('SubsMan: Neues Passwort setzen', $mail->subject);
            return preg_match('~\n\nhttps://example\.org/app/#reset=([a-f0-9]{64})\n\nHast du~', $mail->body, $match) === 1 && $this->works($match[1]);
        }));
        new LinkMailer($this->service, $this->links, $mail, 'https://example.org/app/')->reset($account, self::NOW);
    }

    #[TestWith([1, 'einen Tag'])]
    #[TestWith([7, '7 Tage'])]
    public function testInvitationMailNamesSenderAndDuration(int $days, string $duration): void
    {
        $mail = $this->createMock(MailSender::class);
        $mail->expects(self::once())->method('send')->with('oma@example.org', self::callback(function (Mail $mail) use ($duration): bool {
            self::assertSame('SubsMan: Einladung', $mail->subject);
            self::assertSame(1, preg_match('~^Hallo Oma,\n\nAnna lädt dich zu SubsMan ein\. .* Er gilt ' . $duration . ' und nur einmal\.\n\nhttps://example\.org/app/#invite=([a-f0-9]{64})\n\nKennst du Anna nicht, brauchst du nichts zu tun\.\n$~', $mail->body, $match));
            return $this->works($match[1]);
        }));
        new LinkMailer($this->service, $this->links, $mail, 'https://example.org/app/')->invite(new InviteCommand('admin', 'Oma', Role::Viewer, $days, false), ' Oma@example.org', 'Anna', self::NOW);
    }

    public function testInvitationNeedsAValidAddress(): void
    {
        $mail = $this->createMock(MailSender::class);
        $mail->expects(self::never())->method('send');
        try { new LinkMailer($this->service, $this->links, $mail, 'https://example.org')->invite(new InviteCommand('admin', 'Oma', Role::Viewer, 7, false), 'oma', 'Anna', self::NOW); self::fail('Adresse angenommen.'); }
        catch (AccountRejected $e) { self::assertSame('email', $e->field); }
        self::assertSame([], $this->links->invitations(self::NOW));
    }

    public function testMissingAddressIsReportedBeforeALinkIsCreated(): void
    {
        $account = $this->users->get('other');
        self::assertNotNull($account);
        $this->expectExceptionObject(new AccessRejected('mail.unavailable'));
        new LinkMailer($this->service, $this->links, null, '')->reset($account, self::NOW);
    }
}
