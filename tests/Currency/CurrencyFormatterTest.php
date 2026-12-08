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

namespace Tobento\Service\Money\Test\Currency;

use PHPUnit\Framework\TestCase;
use RoundingMode;
use Tobento\Service\Money\Currency\CurrencyFactory;
use Tobento\Service\Money\Currency\CurrencyFormatter;
use Tobento\Service\Money\Currency\CurrencyFormatterInterface;
use Tobento\Service\Money\Currency\CurrencyInterface;
use Tobento\Service\Money\Currency\SymbolPlacement;
use Tobento\Service\Money\Number\NumberFactory;
use Tobento\Service\Money\Number\NumberInterface;

class CurrencyFormatterTest extends TestCase
{
    public function testThatImplementsInterfaces()
    {
        $this->assertInstanceOf(CurrencyFormatterInterface::class, new CurrencyFormatter());
    }

    public function testFormatMethod()
    {
        $formatter = new CurrencyFormatter();

        $this->assertSame('CHF 1\'234.50', $formatter->format(amount: $this->number('1234.5'), currency: $this->chf()));
    }

    public function testFormatMethodWithSymbolAfter()
    {
        $eur = new CurrencyFactory()->createCurrency(
            key: 'EUR',
            symbol: '€',
            symbolPlacement: SymbolPlacement::After,
            thousandSeparator: '.',
            decimalSeparator: ',',
        );

        $this->assertSame('1.234,50 €', new CurrencyFormatter()->format(amount: $this->number('1234.5'), currency: $eur));
    }

    public function testFormatMethodWithoutSymbolSeparator()
    {
        $usd = new CurrencyFactory()->createCurrency(key: 'USD', symbol: '$', symbolSeparator: '', thousandSeparator: ',');

        $this->assertSame('$1,234.50', new CurrencyFormatter()->format(amount: $this->number('1234.5'), currency: $usd));
    }

    public function testFormatMethodWithNegativeAmount()
    {
        $formatter = new CurrencyFormatter();

        $this->assertSame('CHF -1\'234.50', $formatter->format(amount: $this->number('-1234.5'), currency: $this->chf()));
    }

    public function testFormatMethodUsesKeyIfNoSymbol()
    {
        $currency = new CurrencyFactory()->createCurrency(key: 'CHF', symbol: '');

        $this->assertSame('CHF 10.00', new CurrencyFormatter()->format(amount: $this->number('10'), currency: $currency));
    }

    public function testFormatMethodWithRoundingMode()
    {
        $formatter = new CurrencyFormatter();

        $this->assertSame('CHF 0.13', $formatter->format(amount: $this->number('0.125'), currency: $this->chf()));
        $this->assertSame('CHF 0.12', $formatter->format(amount: $this->number('0.125'), currency: $this->chf(), mode: RoundingMode::HalfEven));
    }

    public function testFormatNumberMethod()
    {
        $formatter = new CurrencyFormatter();

        $this->assertSame('1\'234.50', $formatter->formatNumber(amount: $this->number('1234.5'), currency: $this->chf()));
        $this->assertSame('1\'234\'567.89', $formatter->formatNumber(amount: $this->number('1234567.891'), currency: $this->chf()));
    }

    public function testFormatNumberMethodGroupsThousands()
    {
        $formatter = new CurrencyFormatter();

        $this->assertSame('12.00', $formatter->formatNumber(amount: $this->number('12'), currency: $this->chf()));
        $this->assertSame('100.00', $formatter->formatNumber(amount: $this->number('100'), currency: $this->chf()));
        $this->assertSame('1\'000.00', $formatter->formatNumber(amount: $this->number('1000'), currency: $this->chf()));
        $this->assertSame('100\'000.00', $formatter->formatNumber(amount: $this->number('100000'), currency: $this->chf()));
        $this->assertSame('1\'000\'000.00', $formatter->formatNumber(amount: $this->number('1000000'), currency: $this->chf()));
    }

    public function testFormatNumberMethodPadsDecimals()
    {
        $formatter = new CurrencyFormatter();

        $this->assertSame('0.00', $formatter->formatNumber(amount: $this->number('0'), currency: $this->chf()));
        $this->assertSame('5.50', $formatter->formatNumber(amount: $this->number('5.5'), currency: $this->chf()));
    }

    public function testFormatNumberMethodRoundsToDecimals()
    {
        $formatter = new CurrencyFormatter();

        $this->assertSame('1\'000.00', $formatter->formatNumber(amount: $this->number('999.995'), currency: $this->chf()));
        $this->assertSame('-0.01', $formatter->formatNumber(amount: $this->number('-0.005'), currency: $this->chf()));
    }

    public function testFormatNumberMethodHasNoNegativeZero()
    {
        $formatter = new CurrencyFormatter();

        $this->assertSame('0.00', $formatter->formatNumber(amount: $this->number('-0.001'), currency: $this->chf()));
    }

    public function testFormatNumberMethodWithZeroDecimals()
    {
        $jpy = new CurrencyFactory()->createCurrency(key: 'JPY', decimals: 0);

        $this->assertSame('1\'235', new CurrencyFormatter()->formatNumber(amount: $this->number('1234.5'), currency: $jpy));
    }

    public function testFormatNumberMethodWithThreeDecimals()
    {
        $bhd = new CurrencyFactory()->createCurrency(key: 'BHD', decimals: 3, thousandSeparator: ',');

        $this->assertSame('1,234.568', new CurrencyFormatter()->formatNumber(amount: $this->number('1234.5675'), currency: $bhd));
    }

    public function testFormatNumberMethodWithMultibyteThousandSeparator()
    {
        $currency = new CurrencyFactory()->createCurrency(key: 'CHF', thousandSeparator: '’');

        $this->assertSame('1’234’567.00', new CurrencyFormatter()->formatNumber(amount: $this->number('1234567'), currency: $currency));
    }

    public function testFormatNumberMethodWithoutThousandSeparator()
    {
        $currency = new CurrencyFactory()->createCurrency(key: 'CHF', thousandSeparator: '');

        $this->assertSame('1234567.00', new CurrencyFormatter()->formatNumber(amount: $this->number('1234567'), currency: $currency));
    }

    public function testFormatNumberMethodDoesNotAddSymbol()
    {
        $this->assertStringNotContainsString('CHF', new CurrencyFormatter()->formatNumber(amount: $this->number('10'), currency: $this->chf()));
    }

    public function testCombineMethod()
    {
        $formatter = new CurrencyFormatter();

        $this->assertSame('CHF 1.00', $formatter->combine(number: '1.00', symbol: 'CHF', currency: $this->chf()));
    }

    public function testCombineMethodWithSymbolAfter()
    {
        $eur = new CurrencyFactory()->createCurrency(key: 'EUR', symbolPlacement: SymbolPlacement::After);

        $this->assertSame('1.00 €', new CurrencyFormatter()->combine(number: '1.00', symbol: '€', currency: $eur));
    }

    public function testCombineMethodUsesSymbolSeparatorOfCurrency()
    {
        $currency = new CurrencyFactory()->createCurrency(key: 'CHF', symbolSeparator: "\u{00A0}");

        $this->assertSame("CHF\u{00A0}1.00", new CurrencyFormatter()->combine(number: '1.00', symbol: 'CHF', currency: $currency));
    }

    public function testCombineMethodWithEmptySymbolReturnsNumberOnly()
    {
        $this->assertSame('1.00', new CurrencyFormatter()->combine(number: '1.00', symbol: '', currency: $this->chf()));
    }

    public function testCombineMethodWithPlaceholders()
    {
        // e.g. the price formatter inserting html elements later:
        $this->assertSame('{symbol} {number}', new CurrencyFormatter()->combine(number: '{number}', symbol: '{symbol}', currency: $this->chf()));
    }

    private function chf(): CurrencyInterface
    {
        return new CurrencyFactory()->createCurrency(key: 'CHF');
    }

    private function number(string $value): NumberInterface
    {
        return new NumberFactory()->createNumber(num: $value);
    }
}