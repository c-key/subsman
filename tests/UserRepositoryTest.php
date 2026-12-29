<?php
declare(strict_types=1);

use PHPUnit\Framework\TestCase;
use SubsMan\Application\Access\Role;
use SubsMan\Application\Dto\Account;
use SubsMan\Infrastructure\Persistence\{ConnectionFactory, SqliteUserRepository};

final class UserRepositoryTest extends TestCase
{
    public function testSeparateLoginsAndPublicAccountFields(): void
    {
        $users = new SqliteUserRepository(ConnectionFactory::accounts(':memory:'));
        $users->add(new Account('a', 'one@example.org'), 'first-hash');
        $users->add(new Account('b', 'two@example.org'), 'second-hash');
        self::assertSame('a', $users->findLogin(' ONE@example.org ')?->id);
        self::assertSame('second-hash', $users->findLogin('two@example.org')?->hash);
        self::assertNull($users->findLogin('missing@example.org'));
        self::assertSame(['id'=>'a','email'=>'one@example.org','username'=>null,'role'=>Role::Admin,'blocked'=>false], get_object_vars($users->all()[0]));
    }

    public function testLoginByUsername(): void
    {
        $users = new SqliteUserRepository(ConnectionFactory::accounts(':memory:'));
        $users->add(new Account('a', 'one@example.org', 'Anna'), 'first-hash');
        $users->add(new Account('b', 'two@example.org'), 'second-hash');
        $users->add(new Account('c', 'three@example.org'), 'third-hash');
        self::assertSame('a', $users->findLogin(' anna ')?->id);
        self::assertSame('a', $users->findLogin('one@example.org')?->id);
        self::assertNull($users->findLogin('two'));
    }

    public function testRemovesAccountsButNeverTheLastActiveAdmin(): void
    {
        $users = new SqliteUserRepository(ConnectionFactory::accounts(':memory:'));
        foreach (['a' => 'one', 'b' => 'two', 'c' => 'three'] as $id => $name) { $users->add(new Account($id, "$name@example.org"), 'hash'); }
        self::assertFalse($users->remove('a'));
        self::assertFalse($users->remove('missing'));
        $users->setAccess('b', Role::Admin, true);
        self::assertFalse($users->remove('a'));
        self::assertTrue($users->remove('b'));
        $users->setAccess('c', Role::Admin, false);
        self::assertTrue($users->remove('a'));
        self::assertFalse($users->remove('c'));
        self::assertSame(['c'], array_column($users->all(), 'id'));
    }

    public function testAttemptsExpirePerAddress(): void
    {
        $users = new SqliteUserRepository(ConnectionFactory::accounts(':memory:'));
        for ($i = 0; $i < 12; ++$i) {
            self::assertTrue($users->reserveAttempt('192.0.2.1', 100));
        }
        self::assertFalse($users->reserveAttempt('192.0.2.1', 699));
        self::assertTrue($users->reserveAttempt('192.0.2.2', 699));
        self::assertTrue($users->reserveAttempt('192.0.2.1', 700));
    }
}
