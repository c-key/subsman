<?php
declare(strict_types=1);

use PHPUnit\Framework\TestCase;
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
        self::assertSame(['id'=>'a','email'=>'one@example.org','username'=>null], get_object_vars($users->all()[0]));
    }

    public function testLoginByUsername(): void
    {
        $users = new SqliteUserRepository(ConnectionFactory::accounts(':memory:'));
        $users->add(new Account('a', 'one@example.org', 'Anna'), 'first-hash');
        $users->add(new Account('b', 'two@example.org'), 'second-hash');
        $users->add(new Account('c', 'three@example.org'), 'third-hash');
        self::assertSame('a', $users->findLogin(' anna ')?->id);
        self::assertSame('a', $users->findLogin('one@example.org')?->id);
        self::assertTrue($users->rename('TWO@example.org', 'Bernd'));
        self::assertSame('Bernd', $users->get('b')?->username);
        self::assertFalse($users->rename('missing@example.org', 'Clara'));
        $this->expectException(PDOException::class);
        $users->rename('two@example.org', 'ANNA');
    }

    public function testUsernameCannotLookLikeAnEmailAddress(): void
    {
        $this->expectException(InvalidArgumentException::class);
        new Account('a', 'one@example.org', 'two@example.org');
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
