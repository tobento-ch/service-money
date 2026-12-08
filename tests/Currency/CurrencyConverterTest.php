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
use Tobento\Service\Money\Currency\CompositeExchangeRates;
use Tobento\Service\Money\Currency\CurrencyConverter;
use Tobento\Service\Money\Currency\CurrencyConverterInterface;
use Tobento\Service\Money\Currency\ExchangeRateInterface;
use Tobento\Service\Money\Currency\ExchangeRates;
use Tobento\Service\Money\Currency\ExchangeRatesInterface;
use Tobento\Service\Money\Exception\ExchangeRateNotFoundException;
use Tobento\Service\Money\Number\NumberFactory;
use Tobento\Service\Money\Number\NumberInterface;

class CurrencyConverterTest extends TestCase
{
    public function testThatImplementsInterfaces()
    {
        $converter = new CurrencyConverter(rates: new ExchangeRates(base: 'CHF'));

        $this->assertInstanceOf(CurrencyConverterInterface::class, $converter);
    }

    public function testRatesMethodReturnsSameRates()
    {
        $exchangeRates = new ExchangeRates(base: 'CHF', rates: ['EUR' => '0.96']);

        $converter = new CurrencyConverter(rates: $exchangeRates);

        $this->assertInstanceOf(ExchangeRatesInterface::class, $converter->rates());
        $this->assertSame($exchangeRates, $converter->rates());
    }

    public function testCanConvertMethod()
    {
        $converter = $this->createConverter();

        $this->assertTrue($converter->canConvert(from: 'CHF', to: 'EUR'));
        $this->assertTrue($converter->canConvert(from: 'EUR', to: 'CHF'));
        $this->assertTrue($converter->canConvert(from: 'EUR', to: 'USD'));
        $this->assertFalse($converter->canConvert(from: 'CHF', to: 'GBP'));

        // case-sensitive, 'eur' is another currency:
        $this->assertFalse($converter->canConvert(from: 'CHF', to: 'eur'));
    }

    public function testCanConvertMethodReturnsTrueForSameCurrencyWithoutRate()
    {
        $converter = new CurrencyConverter(rates: new CompositeExchangeRates());

        $this->assertTrue($converter->canConvert(from: 'CHF', to: 'CHF'));
        $this->assertTrue($converter->canConvert(from: 'XYZ', to: 'XYZ'));
    }

    public function testConvertMethod()
    {
        $amount = new NumberFactory()->createNumber(num: '50.00');

        $convertedAmount = $this->createConverter()->convert(amount: $amount, from: 'CHF', to: 'EUR');

        $this->assertInstanceOf(NumberInterface::class, $convertedAmount);
        $this->assertSame('48.0000', $convertedAmount->value());
    }

    public function testConvertMethodWithInverseRateIsUnrounded()
    {
        $amount = new NumberFactory()->createNumber(num: '50.00');

        $convertedAmount = $this->createConverter()->convert(amount: $amount, from: 'EUR', to: 'CHF');

        // 50 / 0.96, rounded later, e.g. by the price calculator:
        $this->assertSame('52.083333333333335000', $convertedAmount->value());
        $this->assertSame('52.08', $convertedAmount->round(precision: 2)->value());
    }

    public function testConvertMethodWithCrossRate()
    {
        $amount = new NumberFactory()->createNumber(num: '100');

        $convertedAmount = $this->createConverter()->convert(amount: $amount, from: 'EUR', to: 'USD');

        // 100 * 1.12 / 0.96:
        $this->assertSame('116.67', $convertedAmount->round(precision: 2)->value());
    }

    public function testConvertMethodWithNegativeAndZeroAmount()
    {
        $numberFactory = new NumberFactory();
        $converter = $this->createConverter();

        $this->assertSame('-48.0000', $converter->convert(amount: $numberFactory->createNumber(num: '-50.00'), from: 'CHF', to: 'EUR')->value());
        $this->assertTrue($converter->convert(amount: $numberFactory->createNumber(num: '0'), from: 'CHF', to: 'EUR')->isZero());
    }

    public function testConvertMethodReturnsSameAmountForSameCurrency()
    {
        $amount = new NumberFactory()->createNumber(num: '50.00');

        $converter = new CurrencyConverter(rates: new CompositeExchangeRates());

        $this->assertSame($amount, $converter->convert(amount: $amount, from: 'CHF', to: 'CHF'));
    }

    public function testConvertMethodThrowsExchangeRateNotFoundExceptionIfNoRate()
    {
        $this->expectException(ExchangeRateNotFoundException::class);
        $this->expectExceptionMessage('No exchange rate found from [CHF] to [GBP]');

        $this->createConverter()->convert(amount: new NumberFactory()->createNumber(num: '50.00'), from: 'CHF', to: 'GBP');
    }

    public function testRateMethod()
    {
        $exchangeRate = $this->createConverter()->rate(from: 'CHF', to: 'EUR');

        $this->assertInstanceOf(ExchangeRateInterface::class, $exchangeRate);
        $this->assertSame('CHF', $exchangeRate->from());
        $this->assertSame('EUR', $exchangeRate->to());
        $this->assertSame('0.96', $exchangeRate->rate()->value());
    }

    public function testRateMethodReturnsRateOfTheRates()
    {
        $exchangeRates = new ExchangeRates(base: 'CHF', rates: ['EUR' => '0.96']);

        $converter = new CurrencyConverter(rates: $exchangeRates);

        $this->assertSame(
            $exchangeRates->rate(from: 'EUR', to: 'CHF')->rate()->value(),
            $converter->rate(from: 'EUR', to: 'CHF')->rate()->value()
        );
    }

    public function testRateMethodThrowsExchangeRateNotFoundExceptionIfNoRate()
    {
        $this->expectException(ExchangeRateNotFoundException::class);
        $this->expectExceptionMessage('No exchange rate found from [CHF] to [GBP]');

        $this->createConverter()->rate(from: 'CHF', to: 'GBP');
    }

    private function createConverter(): CurrencyConverter
    {
        return new CurrencyConverter(rates: new ExchangeRates(base: 'CHF', rates: ['EUR' => '0.96', 'USD' => '1.12']));
    }
}