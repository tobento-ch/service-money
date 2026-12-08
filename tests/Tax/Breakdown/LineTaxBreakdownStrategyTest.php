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
use Tobento\Service\Money\Price\PriceCalculator;
use Tobento\Service\Money\Price\PriceFactory;
use Tobento\Service\Money\Price\PriceInterface;
use Tobento\Service\Money\Tax\Breakdown\LineTaxBreakdownStrategy;
use Tobento\Service\Money\Tax\Breakdown\TaxBreakdownInterface;
use Tobento\Service\Money\Tax\Breakdown\TaxBreakdownStrategyInterface;
use Tobento\Service\Money\Tax\CombinedTax;
use Tobento\Service\Money\Tax\Tax;
use RoundingMode;

class LineTaxBreakdownStrategyTest extends TestCase
{
    public function testThatImplementsInterfaces()
    {
        $this->assertInstanceOf(TaxBreakdownStrategyInterface::class, new LineTaxBreakdownStrategy());
    }

    public function testBreakdownMethodSumsTheLineAmounts()
    {
        // stored line amounts, e.g. of an order:
        $breakdown = new LineTaxBreakdownStrategy()->breakdown(
            prices: [
                $this->price(gross: '10.00', net: '9.25'),
                $this->price(gross: '20.00', net: '18.50'),
                $this->price(gross: '5.55', net: '5.13'),
            ],
            currency: new Currency(key: 'CHF'),
        );

        $this->assertInstanceOf(TaxBreakdownInterface::class, $breakdown);
        $this->assertSame('CHF', $breakdown->currencyKey());
        // the tax is gross minus net of the lines, 2.67, not 2.66 calculated from the summed gross:
        $this->assertSame(['1|8.1' => ['32.88', '35.55', '2.67']], $this->amounts($breakdown));
    }

    public function testBreakdownMethodWithRoundedLines()
    {
        $calculator = new PriceCalculator();
        $currency = new Currency(key: 'CHF');
        $prices = [];

        for ($i = 0; $i < 3; $i++) {
            // net 0.925 rounded to 0.93 per line:
            $prices[] = $calculator->round(price: $this->price(gross: '1.00'), currency: $currency);
        }

        $breakdown = new LineTaxBreakdownStrategy()->breakdown(prices: $prices, currency: $currency);

        // 3 * 0.93, so the tax matches the lines shown:
        $this->assertSame(['1|8.1' => ['2.79', '3.00', '0.21']], $this->amounts($breakdown));
    }

    public function testBreakdownMethodWithUnroundedLinesRoundsTheSums()
    {
        $breakdown = new LineTaxBreakdownStrategy()->breakdown(
            prices: [$this->price(gross: '1.00'), $this->price(gross: '1.00'), $this->price(gross: '1.00')],
            currency: new Currency(key: 'CHF'),
        );

        // 3 * 0.925 = 2.775, rounded once, so round the lines first if the tax must match them:
        $this->assertSame(['1|8.1' => ['2.78', '3.00', '0.22']], $this->amounts($breakdown));
    }

    public function testBreakdownMethodGroupsPerTax()
    {
        $breakdown = new LineTaxBreakdownStrategy()->breakdown(
            prices: [
                $this->price(gross: '10.81', net: '10.00'),
                $this->price(gross: '10.26', net: '10.00', tax: new Tax(id: 2, rate: new Number('2.6'))),
                $this->price(gross: '5.00', tax: null),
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
        $breakdown = new LineTaxBreakdownStrategy()->breakdown(
            prices: [$this->price(gross: '10.81', percentage: '20')],
            currency: new Currency(key: 'CHF'),
        );

        $this->assertSame(['1|8.1' => ['8.00', '8.65', '0.65']], $this->amounts($breakdown));
    }

    public function testBreakdownMethodWithoutCurrencyIsUnrounded()
    {
        $breakdown = new LineTaxBreakdownStrategy()->breakdown(prices: [$this->price(gross: '10.00')]);

        $this->assertSame(['1|8.1' => ['9.2506938020351526', '10.00', '0.7493061979648474']], $this->amounts($breakdown));
    }

    public function testBreakdownMethodWithMode()
    {
        $prices = [$this->price(gross: '10.005', net: '9.255')];
        $strategy = new LineTaxBreakdownStrategy();

        $this->assertSame(['1|8.1' => ['9.26', '10.01', '0.75']], $this->amounts($strategy->breakdown(prices: $prices, currency: new Currency(key: 'CHF'))));
        $this->assertSame(['1|8.1' => ['9.26', '10.00', '0.74']], $this->amounts($strategy->breakdown(prices: $prices, currency: new Currency(key: 'CHF'), mode: RoundingMode::HalfEven)));
    }

    public function testBreakdownMethodSplitsCombinedTax()
    {
        $tax = new CombinedTax('ch', new Tax(id: 1, rate: new Number('8.1')), new Tax(id: 3, rate: new Number('1.0')));

        $breakdown = new LineTaxBreakdownStrategy()->breakdown(
            prices: [$this->price(gross: '109.10', net: '100.00', tax: $tax)],
            currency: new Currency(key: 'CHF'),
        );

        $this->assertSame(
            ['ch|9.1>1|8.1' => ['100.00', '108.10', '8.10'], 'ch|9.1>3|1' => ['100.00', '101.00', '1.00']],
            $this->amounts($breakdown)
        );
    }

    public function testBreakdownMethodSplitsCompoundTax()
    {
        $tax = new CombinedTax('ch', new Tax(id: 1, rate: new Number('8.1')), new Tax(id: 3, rate: new Number('1.0')))->withCompound(3);

        $breakdown = new LineTaxBreakdownStrategy()->breakdown(
            prices: [$this->price(gross: '109.18', net: '100.00', tax: $tax)],
            currency: new Currency(key: 'CHF'),
        );

        // the compound tax on the net plus the previous tax: 108.10 * 1 / 100, the tax amounts add up to 9.18:
        $this->assertSame(
            ['ch|9.181>1|8.1' => ['100.00', '108.10', '8.10'], 'ch|9.181>3|1' => ['108.10', '109.18', '1.08']],
            $this->amounts($breakdown)
        );
    }

    public function testBreakdownMethodThrowsInvalidArgumentExceptionWithoutPrices()
    {
        $this->expectException(InvalidArgumentException::class);

        new LineTaxBreakdownStrategy()->breakdown(prices: []);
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