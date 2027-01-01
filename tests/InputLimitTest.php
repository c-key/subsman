<?php
declare(strict_types=1);

use PHPUnit\Framework\Attributes\{DataProvider, Group};
use PHPUnit\Framework\TestCase;
use SubsMan\Application\Account\AccountRules;
use SubsMan\Application\Budget\Budget;
use SubsMan\Application\Exception\AccountRejected;
use SubsMan\Domain\Exception\InvalidValue;
use SubsMan\Domain\ValueObject\Money;

/** The last accepted and the first rejected value of each limit. */
#[Group('classic')]
final class InputLimitTest extends TestCase
{
    private static function address(int $length): string
    {
        // 64 characters before the "@" are the most that PHP accepts, the domain takes the rest.
        $domain = str_repeat('b', 63) . '.' . str_repeat('c', 60) . '.' . str_repeat('d', $length - 194) . '.org';
        return str_repeat('a', 64) . '@' . $domain;
    }

    public function testLongestAddressIsAccepted(): void
    {
        self::assertSame(self::address(254), AccountRules::email(self::address(254)));
    }

    public function testLongerAddressIsRejected(): void
    {
        $this->expectExceptionObject(new AccountRejected('invalid', 'email'));
        AccountRules::email(self::address(255));
    }

    public function testUsernameLosesSurroundingSpaces(): void
    {
        self::assertSame('Anna', AccountRules::username(' Anna '));
        self::assertNull(AccountRules::username('  '));
    }

    #[DataProvider('acceptedPasswords')]
    public function testPasswordWithinTheLimitsIsHashed(string $password): void
    {
        self::assertTrue(password_verify($password, AccountRules::hash($password)));
    }

    /** @return iterable<string, array{string}> */
    public static function acceptedPasswords(): iterable
    {
        yield 'shortest' => [str_repeat('x', 12)];
        yield 'longest' => [str_repeat('x', 72)];
    }

    #[DataProvider('rejectedPasswords')]
    public function testPasswordOutsideTheLimitsIsRejected(string $password): void
    {
        $this->expectException(AccountRejected::class);
        AccountRules::hash($password);
    }

    /** @return iterable<string, array{string}> */
    public static function rejectedPasswords(): iterable
    {
        yield 'too short' => [str_repeat('x', 11)];
        yield 'too long' => [str_repeat('x', 73)];
        yield 'too many bytes' => [str_repeat('ä', 37)];
        yield 'null byte' => ["twelve-chars\0"];
    }

    public function testBudgetCategoryCountsCharactersInsteadOfBytes(): void
    {
        $category = str_repeat('ä', 80);
        self::assertSame($category, new Budget($category, new Money(100, 'EUR'))->category);
        $this->expectException(InvalidValue::class);
        new Budget($category . 'ä', new Money(100, 'EUR'));
    }

    public function testBudgetOfZeroIsRejected(): void
    {
        $this->expectException(InvalidValue::class);
        new Budget('', new Money(0, 'EUR'));
    }
}
