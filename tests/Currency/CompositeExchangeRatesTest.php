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

use DateTimeImmutable;
use PHPUnit\Framework\TestCase;
use Tobento\Service\Money\Currency\CompositeExchangeRates;
use Tobento\Service\Money\Currency\ExchangeRateInterface;
use Tobento\Service\Money\Currency\ExchangeRates;
use Tobento\Service\Money\Currency\ExchangeRatesInterface;
use Tobento\Service\Money\Exception\ExchangeRateNotFoundException;

class CompositeExchangeRatesTest extends TestCase
{
    public function testThatImplementsInterfaces()
    {
        $exchangeRates = new CompositeExchangeRates();

        $this->assertInstanceOf(ExchangeRatesInterface::class, $exchangeRates);
    }

    public function testConstructorWithoutRates()
    {
        $exchangeRates = new CompositeExchangeRates();

        $this->assertSame([], $exchangeRates->all());
        $this->assertFalse($exchangeRates->has(from: 'CHF', to: 'EUR'));
    }

    public function testConstructorKeepsOrderOfRates()
    {
        $manualRates = new ExchangeRates(base: 'CHF', rates: ['EUR' => '0.96']);
        $bankRates = new ExchangeRates(base: 'EUR', rates: ['USD' => '1.08']);

        $exchangeRates = new CompositeExchangeRates($manualRates, $bankRates);

        $this->assertSame([$manualRates, $bankRates], $exchangeRates->all());
    }

    public function testWithRatesMethodReplacesAllRates()
    {
        $manualRates = new ExchangeRates(base: 'CHF', rates: ['EUR' => '0.96']);
        $bankRates = new ExchangeRates(base: 'EUR', rates: ['USD' => '1.08']);
        $fallbackRates = new ExchangeRates(base: 'CHF', rates: ['GBP' => '0.84']);

        $exchangeRates = new CompositeExchangeRates($manualRates);
        $newExchangeRates = $exchangeRates->withRates($bankRates, $fallbackRates);

        $this->assertNotSame($exchangeRates, $newExchangeRates);
        $this->assertSame([$manualRates], $exchangeRates->all());
        $this->assertSame([$bankRates, $fallbackRates], $newExchangeRates->all());
    }

    public function testWithRatesMethodWithoutRatesRemovesAllRates()
    {
        $exchangeRates = new CompositeExchangeRates(new ExchangeRates(base: 'CHF', rates: ['EUR' => '0.96']));

        $this->assertSame([], $exchangeRates->withRates()->all());
    }

    public function testWithAddedRatesMethodAddsRatesWithLowestPriority()
    {
        $manualRates = new ExchangeRates(base: 'CHF', rates: ['EUR' => '0.96']);
        $bankRates = new ExchangeRates(base: 'CHF', rates: ['EUR' => '0.95', 'USD' => '1.12']);

        $exchangeRates = new CompositeExchangeRates($manualRates);
        $newExchangeRates = $exchangeRates->withAddedRates($bankRates);

        $this->assertNotSame($exchangeRates, $newExchangeRates);
        $this->assertSame([$manualRates], $exchangeRates->all());
        $this->assertSame([$manualRates, $bankRates], $newExchangeRates->all());

        // the manual rate still wins:
        $this->assertSame('0.96', $newExchangeRates->rate(from: 'CHF', to: 'EUR')->rate()->value());
    }

    public function testWithoutRatesMethodRemovesRates()
    {
        $manualRates = new ExchangeRates(base: 'CHF', rates: ['EUR' => '0.96']);
        $bankRates = new ExchangeRates(base: 'EUR', rates: ['USD' => '1.08']);

        $exchangeRates = new CompositeExchangeRates($manualRates, $bankRates);
        $newExchangeRates = $exchangeRates->withoutRates($manualRates);

        $this->assertNotSame($exchangeRates, $newExchangeRates);
        $this->assertSame([$manualRates, $bankRates], $exchangeRates->all());
        $this->assertSame([$bankRates], $newExchangeRates->all());
    }

    public function testWithoutRatesMethodRemovesSameInstancesOnly()
    {
        $manualRates = new ExchangeRates(base: 'CHF', rates: ['EUR' => '0.96']);
        $equalRates = new ExchangeRates(base: 'CHF', rates: ['EUR' => '0.96']);

        $exchangeRates = new CompositeExchangeRates($manualRates)->withoutRates($equalRates);

        $this->assertSame([$manualRates], $exchangeRates->all());
    }

    public function testAllMethodReturnsRatesInOrderOfPriority()
    {
        $manualRates = new ExchangeRates(base: 'CHF', rates: ['EUR' => '0.96']);
        $bankRates = new ExchangeRates(base: 'EUR', rates: ['USD' => '1.08']);
        $fallbackRates = new ExchangeRates(base: 'CHF', rates: ['GBP' => '0.84']);

        $exchangeRates = new CompositeExchangeRates($manualRates)->withAddedRates($bankRates, $fallbackRates);

        $this->assertSame([$manualRates, $bankRates, $fallbackRates], $exchangeRates->all());
    }

    public function testHasMethodReturnsTrueIfAnyRatesHaveTheRate()
    {
        $exchangeRates = new CompositeExchangeRates(
            new ExchangeRates(base: 'CHF', rates: ['EUR' => '0.96']),
            new ExchangeRates(base: 'EUR', rates: ['USD' => '1.08']),
        );

        $this->assertTrue($exchangeRates->has(from: 'CHF', to: 'EUR'));
        $this->assertTrue($exchangeRates->has(from: 'EUR', to: 'CHF'));
        $this->assertTrue($exchangeRates->has(from: 'USD', to: 'EUR'));
    }

    public function testHasMethodReturnsFalseIfNoRatesHaveTheRate()
    {
        $exchangeRates = new CompositeExchangeRates(
            new ExchangeRates(base: 'CHF', rates: ['EUR' => '0.96']),
        );

        $this->assertFalse($exchangeRates->has(from: 'CHF', to: 'GBP'));

        // case-sensitive, 'chf' is another currency:
        $this->assertFalse($exchangeRates->has(from: 'chf', to: 'EUR'));
        $this->assertFalse($exchangeRates->has(from: 'CHF', to: 'eur'));
    }

    public function testHasMethodReturnsTrueForSameCurrency()
    {
        $exchangeRates = new CompositeExchangeRates(
            new ExchangeRates(base: 'CHF', rates: ['EUR' => '0.96']),
        );

        $this->assertTrue($exchangeRates->has(from: 'EUR', to: 'EUR'));

        // also without a rate, its rate is 1:
        $this->assertTrue($exchangeRates->has(from: 'XYZ', to: 'XYZ'));
        $this->assertSame('1', $exchangeRates->rate(from: 'XYZ', to: 'XYZ')->rate()->value());
    }

    public function testHasMethodReturnsTrueForSameCurrencyWithoutRates()
    {
        $exchangeRates = new CompositeExchangeRates();

        $this->assertTrue($exchangeRates->has(from: 'CHF', to: 'CHF'));
        $this->assertFalse($exchangeRates->has(from: 'CHF', to: 'EUR'));
    }

    public function testHasMethodDoesNotChainRatesAcrossRates()
    {
        $exchangeRates = new CompositeExchangeRates(
            new ExchangeRates(base: 'CHF', rates: ['EUR' => '0.96']),
            new ExchangeRates(base: 'EUR', rates: ['USD' => '1.08']),
        );

        $this->assertFalse($exchangeRates->has(from: 'CHF', to: 'USD'));
    }

    public function testRateMethodReturnsRateOfFirstRatesHavingIt()
    {
        $exchangeRates = new CompositeExchangeRates(
            new ExchangeRates(base: 'CHF', rates: ['EUR' => '0.96']),
            new ExchangeRates(base: 'CHF', rates: ['EUR' => '0.95']),
        );

        $exchangeRate = $exchangeRates->rate(from: 'CHF', to: 'EUR');

        $this->assertInstanceOf(ExchangeRateInterface::class, $exchangeRate);
        $this->assertSame('CHF', $exchangeRate->from());
        $this->assertSame('EUR', $exchangeRate->to());
        $this->assertSame('0.96', $exchangeRate->rate()->value());
    }

    public function testRateMethodReturnsRateOfNextRatesIfFirstHasNot()
    {
        $exchangeRates = new CompositeExchangeRates(
            new ExchangeRates(base: 'CHF', rates: ['EUR' => '0.96']),
            new ExchangeRates(base: 'EUR', rates: ['USD' => '1.08']),
        );

        $this->assertSame('1.08', $exchangeRates->rate(from: 'EUR', to: 'USD')->rate()->value());
    }

    public function testRateMethodReturnsCrossRateOfOneRates()
    {
        $exchangeRates = new CompositeExchangeRates(
            new ExchangeRates(base: 'CHF', rates: ['EUR' => '0.96']),
            new ExchangeRates(base: 'EUR', rates: ['CHF' => '1.05', 'USD' => '1.08']),
        );

        $exchangeRate = $exchangeRates->rate(from: 'CHF', to: 'USD');

        $this->assertSame('1.0286', $exchangeRate->rate()->round(precision: 4)->value());
    }

    public function testRateMethodKeepsDateOfItsRates()
    {
        $exchangeRates = new CompositeExchangeRates(
            new ExchangeRates(base: 'CHF', rates: ['EUR' => '0.96'], date: new DateTimeImmutable('2026-12-03')),
            new ExchangeRates(base: 'EUR', rates: ['USD' => '1.08'], date: new DateTimeImmutable('2026-12-01')),
        );

        $this->assertSame('2026-12-03', $exchangeRates->rate(from: 'CHF', to: 'EUR')->date()?->format('Y-m-d'));
        $this->assertSame('2026-12-01', $exchangeRates->rate(from: 'EUR', to: 'USD')->date()?->format('Y-m-d'));
    }

    public function testRateMethodReturnsOneForSameCurrencyWithoutRates()
    {
        $exchangeRate = new CompositeExchangeRates()->rate(from: 'CHF', to: 'CHF');

        $this->assertInstanceOf(ExchangeRateInterface::class, $exchangeRate);
        $this->assertSame('CHF', $exchangeRate->from());
        $this->assertSame('CHF', $exchangeRate->to());
        $this->assertSame('1', $exchangeRate->rate()->value());
        $this->assertNull($exchangeRate->date());
    }

    public function testRateMethodReturnsOneOfSourceWithItsDateForSameCurrency()
    {
        $exchangeRates = new CompositeExchangeRates(
            new ExchangeRates(base: 'CHF', rates: ['EUR' => '0.96'], date: new DateTimeImmutable('2026-12-03')),
        );

        $exchangeRate = $exchangeRates->rate(from: 'EUR', to: 'EUR');

        $this->assertSame('1', $exchangeRate->rate()->value());
        $this->assertSame('2026-12-03', $exchangeRate->date()?->format('Y-m-d'));
    }

    public function testRateMethodThrowsExchangeRateNotFoundExceptionIfNoRatesHaveTheRate()
    {
        $this->expectException(ExchangeRateNotFoundException::class);
        $this->expectExceptionMessage('No exchange rate found from [CHF] to [USD]');

        $exchangeRates = new CompositeExchangeRates(
            new ExchangeRates(base: 'CHF', rates: ['EUR' => '0.96']),
            new ExchangeRates(base: 'EUR', rates: ['USD' => '1.08']),
        );

        $exchangeRates->rate(from: 'CHF', to: 'USD');
    }

    public function testRateMethodThrowsExchangeRateNotFoundExceptionWithoutRates()
    {
        $this->expectException(ExchangeRateNotFoundException::class);

        new CompositeExchangeRates()->rate(from: 'CHF', to: 'EUR');
    }
}