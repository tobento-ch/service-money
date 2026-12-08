<?php

/**
 * TOBENTO
 *
 * @copyright   Tobias Strub, TOBENTO
 * @license     MIT License, see LICENSE file distributed with this source code.
 * @author      Tobias Strub
 * @link        https://www.tobento.ch
 */

declare(strict_types=1);

namespace Tobento\Service\Money\Test\Tax\Breakdown;

use PHPUnit\Framework\TestCase;
use Tobento\Service\Money\Currency\Currency;
use Tobento\Service\Money\Exception\InvalidArgumentException;
use Tobento\Service\Money\Number\Number;
use Tobento\Service\Money\Price\PriceFactory;
use Tobento\Service\Money\Price\PriceInterface;
use Tobento\Service\Money\Tax\Breakdown\NetTaxBreakdownStrategy;
use Tobento\Service\Money\Tax\Breakdown\TaxBreakdownInterface;
use Tobento\Service\Money\Tax\Breakdown\TaxBreakdownStrategyInterface;
use Tobento\Service\Money\Tax\CombinedTax;
use Tobento\Service\Money\Tax\Tax;
use RoundingMode;

class NetTaxBreakdownStrategyTest extends TestCase
{
    public function testThatImplementsInterfaces()
    {
        $this->assertInstanceOf(TaxBreakdownStrategyInterface::class, new NetTaxBreakdownStrategy());
    }

    public function testBreakdownMethod()
    {
        $breakdown = new NetTaxBreakdownStrategy()->breakdown(
            prices: [$this->price(net: '10.00'), $this->price(net: '20.00'), $this->price(net: '5.55')],
            currency: new Currency(key: 'CHF'),
        );

        $this->assertInstanceOf(TaxBreakdownInterface::class, $breakdown);
        $this->assertSame('CHF', $breakdown->currencyKey());
        // 35.55 * 8.1 / 100 = 2.87955:
        $this->assertSame(['1|8.1' => ['35.55', '38.43', '2.88']], $this->amounts($breakdown));
    }

    public function testBreakdownMethodRoundsTheSumNotTheLines()
    {
        $breakdown = new NetTaxBreakdownStrategy()->breakdown(
            prices: [$this->price(net: '0.30'), $this->price(net: '0.30'), $this->price(net: '0.30')],
            currency: new Currency(key: 'CHF'),
        );

        // 0.90 * 8.1 / 100 = 0.0729, not 3 * 0.02 per line:
        $this->assertSame(['1|8.1' => ['0.90', '0.97', '0.07']], $this->amounts($breakdown));
    }

    public function testBreakdownMethodCalculatesFromTheNetOnly()
    {
        // a given gross is not used, the tax is calculated from the net:
        $breakdown = new NetTaxBreakdownStrategy()->breakdown(
            prices: [$this->price(gross: '10.81', net: '9.00')],
            currency: new Currency(key: 'CHF'),
        );

        $this->assertSame(['1|8.1' => ['9.00', '9.73', '0.73']], $this->amounts($breakdown));
    }

    public function testBreakdownMethodGroupsPerTax()
    {
        $breakdown = new NetTaxBreakdownStrategy()->breakdown(
            prices: [
                $this->price(net: '10.00'),
                $this->price(net: '10.00', tax: new Tax(id: 2, rate: new Number('2.6'))),
                $this->price(net: '5.00', tax: null),
            ],
            currency: new Currency(key: 'CHF'),
        );

        $this->assertSame(
            [
                '1|8.1' => ['10.00', '10.81', '0.81'],
                '2|2.6' => ['10.00', '10.26', '0.26'],
                '0|0' => ['5.00', '5.00', '0.00'],
            ],
            $this->amounts($breakdown)
        );
    }

    public function testBreakdownMethodUsesEffectiveAmounts()
    {
        $breakdown = new NetTaxBreakdownStrategy()->breakdown(
            prices: [$this->price(net: '10.00', percentage: '20')],
            currency: new Currency(key: 'CHF'),
        );

        $this->assertSame(['1|8.1' => ['8.00', '8.65', '0.65']], $this->amounts($breakdown));
    }

    public function testBreakdownMethodWithoutCurrencyIsUnrounded()
    {
        $breakdown = new NetTaxBreakdownStrategy()->breakdown(prices: [$this->price(net: '9.99')]);

        $this->assertSame(['1|8.1' => ['9.99', '10.79919', '0.80919']], $this->amounts($breakdown));
    }

    public function testBreakdownMethodWithMode()
    {
        $prices = [$this->price(net: '0.50', tax: new Tax(id: 9, rate: new Number('1.0')))];
        $strategy = new NetTaxBreakdownStrategy();

        // 0.50 * 1 / 100 = 0.005:
        $this->assertSame('0.01', $strategy->breakdown(prices: $prices, currency: new Currency(key: 'CHF'))->taxAmount()->value());
        $this->assertSame('0.00', $strategy->breakdown(prices: $prices, currency: new Currency(key: 'CHF'), mode: RoundingMode::HalfEven)->taxAmount()->value());
    }

    public function testBreakdownMethodSplitsCombinedTax()
    {
        $tax = new CombinedTax('ch', new Tax(id: 1, rate: new Number('8.1')), new Tax(id: 3, rate: new Number('1.0')));

        $breakdown = new NetTaxBreakdownStrategy()->breakdown(
            prices: [$this->price(net: '100.00', tax: $tax)],
            currency: new Currency(key: 'CHF'),
        );

        $this->assertSame(
            ['ch|9.1>1|8.1' => ['100.00', '108.10', '8.10'], 'ch|9.1>3|1' => ['100.00', '101.00', '1.00']],
            $this->amounts($breakdown)
        );
        $this->assertSame('109.10', $breakdown->gross()->value());
    }

    public function testBreakdownMethodSplitsCompoundTax()
    {
        $tax = new CombinedTax('ch', new Tax(id: 1, rate: new Number('8.1')), new Tax(id: 3, rate: new Number('1.0')))->withCompound(3);

        $breakdown = new NetTaxBreakdownStrategy()->breakdown(
            prices: [$this->price(net: '100.00', tax: $tax)],
            currency: new Currency(key: 'CHF'),
        );

        // each tax rounded on its own, the compound tax on the net plus the previous tax: 108.10 * 1 / 100:
        $this->assertSame(
            ['ch|9.181>1|8.1' => ['100.00', '108.10', '8.10'], 'ch|9.181>3|1' => ['108.10', '109.18', '1.08']],
            $this->amounts($breakdown)
        );
        $this->assertSame('9.18', $breakdown->taxAmount()->value());
    }

    public function testBreakdownMethodThrowsInvalidArgumentExceptionWithoutPrices()
    {
        $this->expectException(InvalidArgumentException::class);

        new NetTaxBreakdownStrategy()->breakdown(prices: []);
    }

    /**
     * Returns the net, gross and tax amount per item key.
     *
     * @param TaxBreakdownInterface $breakdown
     * @return array<string, array{0: string, 1: string, 2: string}>
     */
    private function amounts(TaxBreakdownInterface $breakdown): array
    {
        $amounts = [];

        foreach ($breakdown->all() as $key => $item) {
            $amounts[$key] = [$item->net()->value(), $item->gross()->value(), $item->taxAmount()->value()];
        }

        return $amounts;
    }

    private function price(mixed ...$parameters): PriceInterface
    {
        return new PriceFactory(defaultCurrencyKey: 'CHF')->createPrice(...['tax' => new Tax(id: 1, rate: new Number('8.1')), ...$parameters]);
    }
}