<?php

declare(strict_types=1);

namespace Tbbc\MoneyBundle\Tests\Command;

use PHPUnit\Framework\MockObject\MockObject;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Tester\CommandTester;
use Tbbc\MoneyBundle\Command\RatioFetchCommand;
use Tbbc\MoneyBundle\MoneyException;
use Tbbc\MoneyBundle\Pair\PairManagerInterface;

final class RatioFetchCommandTest extends KernelTestCase
{
    /**
     * @var MockObject&PairManagerInterface
     */
    private MockObject $pairManager;

    protected function setUp(): void
    {
        $this->pairManager = $this->createMock(PairManagerInterface::class);
    }

    public function testWillWriteOk(): void
    {
        $this->pairManager
            ->expects($this->once())
            ->method('saveRatioListFromRatioProvider');
        $this->pairManager
            ->expects($this->once())
            ->method('getRatioList')
            ->willReturn([
                'EUR' => 1.1,
                'USD' => 1.2,
            ]);

        $command = new RatioFetchCommand($this->pairManager);
        $tester = new CommandTester($command);
        $tester->execute([]);
        $this->assertSame(Command::SUCCESS, $tester->getStatusCode());
        $output = $tester->getDisplay();
        $this->assertStringContainsString('[EUR] => 1.1', $output);
    }

    public function testWillWriteExceptionMessage(): void
    {
        $this->pairManager
            ->expects($this->once())
            ->method('saveRatioListFromRatioProvider')
            ->willThrowException(new MoneyException('test'));

        $this->pairManager
            ->expects($this->never())
            ->method('getRatioList');

        $command = new RatioFetchCommand($this->pairManager);
        $tester = new CommandTester($command);
        $tester->execute([]);
        $this->assertSame(Command::FAILURE, $tester->getStatusCode());
        $output = $tester->getDisplay();
        $this->assertStringContainsString('ERROR during fetch ratio : test', $output);
    }
}
