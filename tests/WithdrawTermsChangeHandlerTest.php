<?php
declare(strict_types=1);

use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\TestCase;
use SubsMan\Application\Contract\WithdrawTermsChange\{WithdrawTermsChangeCommand, WithdrawTermsChangeHandler};
use SubsMan\Application\Exception\{Conflict, NotFound};
use SubsMan\Application\Port\ContractRepository;
use SubsMan\Domain\{Contract, ContractDetails};
use SubsMan\Domain\ValueObject\{Day, Money, Terms};

#[Group('london')]
final class WithdrawTermsChangeHandlerTest extends TestCase
{
    private const ID = 'abcdef0123456789abcdef0123456789';

    private function contract(): Contract
    {
        $start = new Day('2026-01-01');
        $contract = new Contract(self::ID, $start, new ContractDetails('Mobil'), $start, revision: 2);
        $contract->schedule(new Terms($start, new Money(999, 'EUR'), 'Basic', ''));
        $contract->schedule(new Terms(new Day('2027-01-01'), new Money(1299, 'EUR'), 'Plus', ''));
        return $contract;
    }

    public function testSavesChangedAggregateOnce(): void
    {
        $repository = $this->createMock(ContractRepository::class);
        $repository->expects(self::once())->method('get')->with(self::ID)->willReturn($this->contract());
        $repository->expects(self::once())->method('save')->with(self::callback(
            static fn(Contract $c): bool => $c->id === self::ID && $c->revision === 2 && count($c->conditions()) === 1
        ));
        (new WithdrawTermsChangeHandler($repository, new Day('2026-12-31')))
            ->handle(new WithdrawTermsChangeCommand(self::ID, 2, new Day('2027-01-01')));
    }

    public function testStaleRevisionNeverWrites(): void
    {
        $repository = $this->createMock(ContractRepository::class);
        $repository->method('get')->willReturn($this->contract());
        $repository->expects(self::never())->method('save');
        $this->expectException(Conflict::class);
        (new WithdrawTermsChangeHandler($repository, new Day('2026-12-31')))
            ->handle(new WithdrawTermsChangeCommand(self::ID, 1, new Day('2027-01-01')));
    }

    public function testMissingContractNeverWrites(): void
    {
        $repository = $this->createMock(ContractRepository::class);
        $repository->method('get')->willReturn(null);
        $repository->expects(self::never())->method('save');
        $this->expectException(NotFound::class);
        (new WithdrawTermsChangeHandler($repository, new Day('2026-12-31')))
            ->handle(new WithdrawTermsChangeCommand(self::ID, 2, new Day('2027-01-01')));
    }
}
