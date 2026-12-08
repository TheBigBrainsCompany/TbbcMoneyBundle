<?php

declare(strict_types=1);

namespace Tbbc\MoneyBundle\Tests\DependencyInjection;

use PHPUnit\Framework\TestCase;
use Symfony\Component\DependencyInjection\ContainerBuilder;
use Symfony\Component\DependencyInjection\Reference;
use Symfony\Contracts\EventDispatcher\EventDispatcherInterface;
use Tbbc\MoneyBundle\DependencyInjection\TbbcMoneyExtension;
use Tbbc\MoneyBundle\Pair\PairManagerInterface;

final class TbbcMoneyExtensionTest extends TestCase
{
    /**
     * Symfony 8.2 deprecates the Symfony\Component\EventDispatcher\EventDispatcherInterface alias.
     */
    public function testPairManagerUsesContractsEventDispatcher(): void
    {
        $container = new ContainerBuilder();
        (new TbbcMoneyExtension())->load([[
            'currencies' => ['USD', 'EUR'],
            'reference_currency' => 'EUR',
        ]], $container);

        $dispatcher = $container->getDefinition(PairManagerInterface::class)->getArgument('$dispatcher');

        $this->assertInstanceOf(Reference::class, $dispatcher);
        $this->assertSame(EventDispatcherInterface::class, (string) $dispatcher);
    }
}
