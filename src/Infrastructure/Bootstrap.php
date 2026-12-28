<?php
declare(strict_types=1);
namespace SubsMan\Infrastructure;

use DI\ContainerBuilder;
use Monolog\Handler\ErrorLogHandler;
use Monolog\Logger;
use Psr\Container\ContainerInterface;
use Psr\Log\LoggerInterface;
use SubsMan\Presentation\Http\Kernel;

final class Bootstrap
{
    public static function container(): ContainerInterface
    {
        $builder = new ContainerBuilder();
        $builder->addDefinitions([
            LoggerInterface::class => static fn() => new Logger('subsman', [new ErrorLogHandler()]),
            Installation::class => static fn() => new Installation(),
            Kernel::class => \DI\autowire(),
        ]);
        return $builder->build();
    }
}
