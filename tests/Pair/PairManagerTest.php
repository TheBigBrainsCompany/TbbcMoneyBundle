<?php

declare(strict_types=1);

namespace Tbbc\MoneyBundle\Tests\Pair;

use Money\Currency;
use Money\Money;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;
use Symfony\Component\EventDispatcher\EventDispatcher;
use Tbbc\MoneyBundle\MoneyException;
use Tbbc\MoneyBundle\Pair\PairManager;
use Tbbc\MoneyBundle\Pair\RatioProvider\StaticRatioProvider;
use Tbbc\MoneyBundle\Pair\Storage\CsvStorage;
use Tbbc\MoneyBundle\Tests\MoneyAssert;

final class PairManagerTest extends KernelTestCase
{
    use MoneyAssert;

    private PairManager $manager;

    private string $fileName;

    protected function setUp(): void
    {
        self::bootKernel();
        $this->fileName = self::getContainer()->getParameter('kernel.cache_dir') . '/pair.csv';
        if (file_exists($this->fileName)) {
            unlink($this->fileName);
        }

        $storage = new CsvStorage($this->fileName, 'EUR');
        $this->manager = new PairManager(
            $storage,
            ['EUR', 'USD', 'CAD'],
            'EUR',
            $this->createStub(EventDispatcher::class)
        );
    }

    protected function tearDown(): void
    {
        if (file_exists($this->fileName)) {
            unlink($this->fileName);
        }
    }

    public function testRatio(): void
    {
        $eur = Money::EUR(100);
        $sameEur = $this->manager->convert($eur, 'EUR');
        $this->assertMoneySame($eur, $sameEur);
        try {
            $this->manager->convert($eur, 'USD');
            $this->fail();
        } catch (MoneyException) {
            $this->assertTrue(true);
        }

        $this->manager->saveRatio('USD', 1.25);
        $usd = $this->manager->convert($eur, 'USD');
        $this->assertMoneySame(Money::USD(125), $usd);

        $this->manager->saveRatio('CAD', 1.50);
        $cad = $this->manager->convert($usd, 'CAD');
        $this->assertMoneySame(Money::CAD(150), $cad);
    }

    public function testSave(): void
    {
        $this->manager->saveRatio('USD', 1.25);
        $this->assertSame(
            "EUR;1\nUSD;1.25\n",
            file_get_contents($this->fileName)
        );
        $this->manager->saveRatio('CAD', 1.50);
        $this->assertSame(
            "EUR;1\nUSD;1.25\nCAD;1.5\n",
            file_get_contents($this->fileName)
        );
        $this->assertSame(
            [
                'EUR' => 1.0,
                'USD' => 1.25,
                'CAD' => 1.5,
            ],
            $this->manager->getRatioList()
        );
    }

    public function testCurrencyCodeList(): void
    {
        $this->assertSame(
            ['EUR', 'USD', 'CAD'],
            $this->manager->getCurrencyCodeList()
        );
    }

    public function testRatioExceptions(): void
    {
        $this->expectException(MoneyException::class);
        $this->manager->saveRatio('USD', -2.3);
    }

    public function testCurrencyWithoutRatio(): void
    {
        $this->expectException(MoneyException::class);
        $eur = Money::BSD(100);
        $this->manager->convert($eur, 'EUR');
    }

    public function testQuoteWithNonFiniteRatio(): void
    {
        $this->manager->saveRatio('USD', 1e200);
        $this->manager->saveRatio('CAD', 1e-200);

        $this->expectException(MoneyException::class);
        $this->expectExceptionMessageIsOrContains('invalid ratio INF for currency pair CAD/USD');
        $this->manager->quote(new Currency('CAD'), new Currency('USD'));
    }

    public function testRatioProvider(): void
    {
        // Provider
        $provider = new StaticRatioProvider();
        $provider->setRatio('EUR', 'USD', 1.08);
        $provider->setRatio('EUR', 'CAD', 1.54);

        // Store rates in manager
        $this->manager->setRatioProvider($provider);
        $this->manager->saveRatioListFromRatioProvider();

        // Check saved rates
        $this->assertEqualsWithDelta(1.08, $this->manager->getRelativeRatio('EUR', 'USD'), PHP_FLOAT_EPSILON);
        $this->assertEqualsWithDelta(1.54, $this->manager->getRelativeRatio('EUR', 'CAD'), PHP_FLOAT_EPSILON);

        // Change provider rates and make sure stored rates are not touched
        $provider->setRatio('EUR', 'USD', 2.2);
        $provider->setRatio('EUR', 'CAD', 1.83);
        $this->assertEqualsWithDelta(1.08, $this->manager->getRelativeRatio('EUR', 'USD'), PHP_FLOAT_EPSILON);
        $this->assertEqualsWithDelta(1.54, $this->manager->getRelativeRatio('EUR', 'CAD'), PHP_FLOAT_EPSILON);
    }

    public function testNoRatioProvider(): void
    {
        $this->expectException(MoneyException::class);

        $this->manager->saveRatioListFromRatioProvider();
    }
}
