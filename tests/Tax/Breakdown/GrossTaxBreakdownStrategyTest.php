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
use Tobento\Service\Money\Exception\CurrencyMismatchException;
use Tobento\Service\Money\Exception\InvalidArgumentException;
use Tobento\Service\Money\Number\Number;
use Tobento\Service\Money\Price\PriceFactory;
use Tobento\Service\Money\Price\PriceInterface;
use Tobento\Service\Money\Tax\Breakdown\GrossTaxBreakdownStrategy;
use Tobento\Service\Money\Tax\Breakdown\TaxBreakdownInterface;
use Tobento\Service\Money\Tax\Breakdown\TaxBreakdownStrategyInterface;
use Tobento\Service\Money\Tax\CombinedTax;
use Tobento\Service\Money\Tax\MixedTax;
use Tobento\Service\Money\Tax\Tax;
use RoundingMode;

class GrossTaxBreakdownStrategyTest extends TestCase
{
    public function testThatImplementsInterfaces()
    {
        $this->assertInstanceOf(TaxBreakdownStrategyInterface::class, new GrossTaxBreakdownStrategy());
    }

    public function testBreakdownMethod()
    {
        $breakdown = new GrossTaxBreakdownStrategy()->breakdown(
            prices: [$this->price(gross: '10.00'), $this->price(gross: '20.00'), $this->price(gross: '5.55')],
            currency: new Currency(key: 'CHF'),
        );

        $this->assertInstanceOf(TaxBreakdownInterface::class, $breakdown);
        $this->assertSame('CHF', $breakdown->currencyKey());
        // 35.55 * 8.1 / 108.1 = 2.6638:
        $this->assertSame(['1|8.1' => ['32.89', '35.55', '2.66']], $this->amounts($breakdown));
    }

    public function testBreakdownMethodRoundsTheSumNotTheLines()
    {
        $breakdown = new GrossTaxBreakdownStrategy()->breakdown(
            prices: [$this->price(gross: '1.00'), $this->price(gross: '1.00'), $this->price(gross: '1.00')],
            currency: new Currency(key: 'CHF'),
        );

        // 3.00 * 8.1 / 108.1 = 0.2248, not 3 * 0.07 per line:
        $this->assertSame(['1|8.1' => ['2.78', '3.00', '0.22']], $this->amounts($breakdown));
    }

    public function testBreakdownMethodGroupsPerTax()
    {
        $breakdown = new GrossTaxBreakdownStrategy()->breakdown(
            prices: [
                $this->price(gross: '10.81'),
                $this->price(gross: '10.26', tax: new Tax(id: 2, rate: new Number('2.6'))),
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
        $this->assertSame('26.07', $breakdown->gross()->value());
        $this->assertSame('1.07', $breakdown->taxAmount()->value());
    }

    public function testBreakdownMethodSeparatesSameTaxWithOtherRate()
    {
        // e.g. an order over a rate change, same id, another rate:
        $breakdown = new GrossTaxBreakdownStrategy()->breakdown(
            prices: [$this->price(gross: '10.81'), $this->price(gross: '10.77', tax: new Tax(id: 1, rate: new Number('7.7')))],
            currency: new Currency(key: 'CHF'),
        );

        $this->assertSame(
            ['1|8.1' => ['10.00', '10.81', '0.81'], '1|7.7' => ['10.00', '10.77', '0.77']],
            $this->amounts($breakdown)
        );
    }

    public function testBreakdownMethodGroupsSameRateWithOtherScale()
    {
        $breakdown = new GrossTaxBreakdownStrategy()->breakdown(
            prices: [$this->price(gross: '10.00'), $this->price(gross: '10.00', tax: new Tax(id: 1, rate: new Number('8.10')))],
            currency: new Currency(key: 'CHF'),
        );

        $this->assertSame(['1|8.1'], array_keys($breakdown->all()));
    }

    public function testBreakdownMethodUsesEffectiveAmounts()
    {
        $breakdown = new GrossTaxBreakdownStrategy()->breakdown(
            prices: [$this->price(gross: '10.81', percentage: '20')],
            currency: new Currency(key: 'CHF'),
        );

        // the discount 8.648:
        $this->assertSame(['1|8.1' => ['8.00', '8.65', '0.65']], $this->amounts($breakdown));
    }

    public function testBreakdownMethodWithNegativeLine()
    {
        // e.g. a voucher allocated on the line:
        $breakdown = new GrossTaxBreakdownStrategy()->breakdown(
            prices: [$this->price(gross: '50.00'), $this->price(gross: '-10.00')],
            currency: new Currency(key: 'CHF'),
        );

        $this->assertSame(['1|8.1' => ['37.00', '40.00', '3.00']], $this->amounts($breakdown));
    }

    public function testBreakdownMethodWithoutCurrencyIsUnrounded()
    {
        $breakdown = new GrossTaxBreakdownStrategy()->breakdown(prices: [$this->price(gross: '10.00')]);

        $this->assertSame(['1|8.1' => ['9.2506938020351526', '10.00', '0.7493061979648474']], $this->amounts($breakdown));
    }

    public function testBreakdownMethodWithMode()
    {
        $prices = [$this->price(gross: '10.00', net: '10.00', tax: new Tax(id: 1, rate: new Number('0.5')))];

        // 10.00 * 0.5 / 100.5 = 0.04975:
        $this->assertSame('0.05', new GrossTaxBreakdownStrategy()->breakdown(prices: $prices, currency: new Currency(key: 'CHF'))->taxAmount()->value());
        $this->assertSame('0.04', new GrossTaxBreakdownStrategy()->breakdown(prices: $prices, currency: new Currency(key: 'CHF'), mode: RoundingMode::TowardsZero)->taxAmount()->value());
    }

    public function testBreakdownMethodWithCurrencyDecimals()
    {
        $breakdown = new GrossTaxBreakdownStrategy()->breakdown(
            prices: [$this->price(gross: '1000', currencyKey: 'JPY')],
            currency: new Currency(key: 'JPY', decimals: 0),
        );

        // 1000 * 8.1 / 108.1 = 74.93:
        $this->assertSame(['1|8.1' => ['925', '1000', '75']], $this->amounts($breakdown));
    }

    public function testBreakdownMethodSplitsCombinedTax()
    {
        $tax = new CombinedTax('ch', new Tax(id: 1, rate: new Number('8.1')), new Tax(id: 3, rate: new Number('1.0')));

        $breakdown = new GrossTaxBreakdownStrategy()->breakdown(
            prices: [$this->price(gross: '109.10', net: '100.00', tax: $tax)],
            currency: new Currency(key: 'CHF'),
        );

        $this->assertSame(
            ['ch|9.1>1|8.1' => ['100.00', '108.10', '8.10'], 'ch|9.1>3|1' => ['100.00', '101.00', '1.00']],
            $this->amounts($breakdown)
        );
        $this->assertSame($tax, $breakdown->all()['ch|9.1>1|8.1']->parent());
        // the net counted once:
        $this->assertSame('100.00', $breakdown->net()->value());
        $this->assertSame('9.10', $breakdown->taxAmount()->value());
    }

    public function testBreakdownMethodSplitsCompoundTax()
    {
        $tax = new CombinedTax('ch', new Tax(id: 1, rate: new Number('8.1')), new Tax(id: 3, rate: new Number('1.0')))->withCompound(3);

        $breakdown = new GrossTaxBreakdownStrategy()->breakdown(
            prices: [$this->price(net: '100.00', tax: $tax)],
            currency: new Currency(key: 'CHF'),
        );

        // the compound tax on the net plus the previous tax, the last gets the rest, so they add up exactly:
        $this->assertSame(
            ['ch|9.181>1|8.1' => ['100.00', '108.10', '8.10'], 'ch|9.181>3|1' => ['108.10', '109.18', '1.08']],
            $this->amounts($breakdown)
        );
        $this->assertSame('9.18', $breakdown->taxAmount()->value());
        $this->assertSame('109.18', $breakdown->gross()->value());
    }

    public function testBreakdownMethodThrowsInvalidArgumentExceptionWithoutPrices()
    {
        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('At least one price is required');

        new GrossTaxBreakdownStrategy()->breakdown(prices: []);
    }

    public function testBreakdownMethodThrowsInvalidArgumentExceptionWithMixedTax()
    {
        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('Tax breakdown requires the line prices, not a sum with mixed taxes');

        new GrossTaxBreakdownStrategy()->breakdown(prices: [$this->price(gross: '10.00', net: '9.00', tax: new MixedTax())]);
    }

    public function testBreakdownMethodThrowsCurrencyMismatchExceptionWithOtherCurrencies()
    {
        $this->expectException(CurrencyMismatchException::class);

        new GrossTaxBreakdownStrategy()->breakdown(prices: [$this->price(gross: '10.00'), $this->price(gross: '10.00', currencyKey: 'EUR')]);
    }

    public function testBreakdownMethodThrowsCurrencyMismatchExceptionWithOtherCurrency()
    {
        $this->expectException(CurrencyMismatchException::class);
        $this->expectExceptionMessage('Currency mismatch: expected [CHF] but got [EUR]');

        new GrossTaxBreakdownStrategy()->breakdown(prices: [$this->price(gross: '10.00')], currency: new Currency(key: 'EUR'));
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