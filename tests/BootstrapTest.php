<?php
declare(strict_types=1);

use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\TestCase;
use Psr\Log\LoggerInterface;
use SubsMan\Infrastructure\{Bootstrap, Installation};
use SubsMan\Presentation\Http\Kernel;

#[Group('classic')]
final class BootstrapTest extends TestCase
{
    public function testHttpCompositionWithoutOpeningProductionStorage(): void
    {
        $container = Bootstrap::container();
        $container->set(Installation::class, (new ReflectionClass(Installation::class))->newInstanceWithoutConstructor());
        self::assertInstanceOf(LoggerInterface::class, $container->get(LoggerInterface::class));
        self::assertInstanceOf(Kernel::class, $container->get(Kernel::class));
    }
}
