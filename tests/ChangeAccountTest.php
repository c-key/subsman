<?php
declare(strict_types=1);

use PHPUnit\Framework\Attributes\{DataProvider, Group};
use PHPUnit\Framework\TestCase;
use SubsMan\Application\Access\Role;
use SubsMan\Application\Account\{ChangeAccountCommand, ChangeAccountHandler};
use SubsMan\Application\Dto\Account;
use SubsMan\Application\Exception\AccountRejected;
use SubsMan\Infrastructure\Persistence\{ConnectionFactory, SqliteUserRepository};

#[Group('classic')]
final class ChangeAccountTest extends TestCase
{
    private const string PASSWORD = 'current-password';
    private SqliteUserRepository $users;

    #[\Override]
    protected function setUp(): void
    {
        $this->users = new SqliteUserRepository(ConnectionFactory::accounts(':memory:'));
        $this->users->add(new Account('a', 'one@example.org', 'Anna'), password_hash(self::PASSWORD, PASSWORD_BCRYPT, ['cost' => 4]));
        $this->users->add(new Account('b', 'two@example.org', 'Bernd'), 'other-hash');
    }

    private function change(string $email = 'one@example.org', string $username = 'Anna', string $new = '', string $current = self::PASSWORD): void
    {
        (new ChangeAccountHandler($this->users))->handle(new ChangeAccountCommand('a', $email, $username, $new, $current));
    }

    public function testNameAndAddressChangeWithoutTouchingThePassword(): void
    {
        $this->change(' New@example.org ', '');
        self::assertEquals(new Account('a', 'new@example.org', role: Role::Admin), $this->users->get('a'));
        self::assertNull($this->users->findLogin('one@example.org'));
        self::assertTrue(password_verify(self::PASSWORD, (string)$this->users->findLogin('new@example.org')?->hash));
        self::assertSame('other-hash', $this->users->credentials('b')?->hash);
    }

    public function testUsernameAloneNeedsNoPassword(): void
    {
        $this->change(username: 'Annika', current: '');
        self::assertSame('Annika', $this->users->get('a')?->username);
        self::assertTrue(password_verify(self::PASSWORD, (string)$this->users->credentials('a')?->hash));
    }

    public function testNewPasswordReplacesTheOldOne(): void
    {
        $this->change(new: 'another-password');
        $hash = (string)$this->users->credentials('a')?->hash;
        self::assertTrue(password_verify('another-password', $hash));
        self::assertFalse(password_verify(self::PASSWORD, $hash));
    }

    /** @return iterable<string, array{array<string, string>, string, string}> */
    public static function rejected(): iterable
    {
        yield 'wrong password' => [['new' => 'another-password', 'current' => 'guess'], 'password', 'currentPassword'];
        yield 'address without password' => [['email' => 'new@example.org', 'current' => ''], 'password', 'currentPassword'];
        yield 'short password' => [['new' => 'short'], 'invalid', 'newPassword'];
        yield 'no address' => [['email' => 'nobody'], 'invalid', 'email'];
        yield 'name like an address' => [['username' => 'two@example.org'], 'invalid', 'username'];
        yield 'foreign address' => [['email' => 'TWO@example.org'], 'taken', 'email'];
        yield 'foreign name' => [['username' => 'BERND'], 'taken', 'username'];
    }

    /** @param array<string, string> $input */
    #[DataProvider('rejected')]
    public function testRejectedChangeLeavesTheAccountUntouched(array $input, string $reason, string $field): void
    {
        $before = [$this->users->get('a'), $this->users->credentials('a')];
        try {
            $this->change(...$input);
            self::fail('Änderung hätte abgelehnt werden müssen.');
        } catch (AccountRejected $rejected) {
            self::assertSame([$reason, $field], [$rejected->reason, $rejected->field]);
        }
        self::assertEquals($before, [$this->users->get('a'), $this->users->credentials('a')]);
    }
}
