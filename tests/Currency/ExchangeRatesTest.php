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
use Tobento\Service\Money\Currency\ExchangeRateInterface;
use Tobento\Service\Money\Currency\ExchangeRates;
use Tobento\Service\Money\Currency\ExchangeRatesInterface;
use Tobento\Service\Money\Exception\ExchangeRateNotFoundException;
use Tobento\Service\Money\Exception\InvalidArgumentException;
use Tobento\Service\Money\Number\NumberFactory;
use Tobento\Service\Money\Number\NumberInterface;

class ExchangeRatesTest extends TestCase
{
    public function testThatImplementsInterfaces()
    {
        $this->assertInstanceOf(ExchangeRatesInterface::class, new ExchangeRates(base: 'CHF'));
    }

    public function testConstructorWithAllParameters()
    {
        $date = new DateTimeImmutable('2026-12-01');

        $exchangeRates = new ExchangeRates(base: 'CHF', rates: ['EUR' => '0.96', 'USD' => '1.12'], date: $date);

        $this->assertSame('CHF', $exchangeRates->base());
        $this->assertSame(['EUR', 'USD'], array_keys($exchangeRates->all()));
        $this->assertSame($date, $exchangeRates->date());
    }

    public function testDefaultValues()
    {
        $exchangeRates = new ExchangeRates(base: 'CHF');

        $this->assertSame([], $exchangeRates->all());
        $this->assertNull($exchangeRates->date());
    }

    public function testConstructorAcceptsRatesOfAnyNumberType()
    {
        $exchangeRates = new ExchangeRates(base: 'CHF', rates: [
            'EUR' => '0.96',
            'JPY' => 110,
            'USD' => new NumberFactory()->createNumber(num: '1.12'),
            // e.g. decoded from the json of an api:
            'GBP' => 0.84,
        ]);

        $this->assertSame('0.96', $exchangeRates->all()['EUR']->value());
        $this->assertSame('110', $exchangeRates->all()['JPY']->value());
        $this->assertSame('1.12', $exchangeRates->all()['USD']->value());
        $this->assertSame('0.84', $exchangeRates->all()['GBP']->value());
    }

    public function testConstructorThrowsInvalidArgumentExceptionIfBaseIsEmpty()
    {
        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('Base currency key must not be empty');

        new ExchangeRates(base: ' ');
    }

    public function testConstructorThrowsInvalidArgumentExceptionIfRateIsZero()
    {
        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('Exchange rate [0] must be greater than zero');

        new ExchangeRates(base: 'CHF', rates: ['EUR' => '0']);
    }

    public function testConstructorThrowsInvalidArgumentExceptionIfRateIsNegative()
    {
        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('Exchange rate [-0.96] must be greater than zero');

        new ExchangeRates(base: 'CHF', rates: ['EUR' => '-0.96']);
    }

    public function testConstructorThrowsInvalidArgumentExceptionIfRateIsInvalid()
    {
        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('Invalid number [abc]');

        new ExchangeRates(base: 'CHF', rates: ['EUR' => 'abc']);
    }

    public function testConstructorThrowsInvalidArgumentExceptionIfRateIsInvalidType()
    {
        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('Invalid exchange rate of type [null]');

        new ExchangeRates(base: 'CHF', rates: ['EUR' => null]);
    }

    public function testWithAddedRateMethodAddsRate()
    {
        $exchangeRates = new ExchangeRates(base: 'CHF', rates: ['EUR' => '0.96']);
        $newExchangeRates = $exchangeRates->withAddedRate(currencyKey: 'USD', rate: '1.12');

        $this->assertNotSame($exchangeRates, $newExchangeRates);
        $this->assertSame(['EUR'], array_keys($exchangeRates->all()));
        $this->assertSame(['EUR', 'USD'], array_keys($newExchangeRates->all()));
        $this->assertSame('1.12', $newExchangeRates->all()['USD']->value());
    }

    public function testWithAddedRateMethodReplacesRateOfSameCurrency()
    {
        $exchangeRates = new ExchangeRates(base: 'CHF', rates: ['EUR' => '0.96'])
            ->withAddedRate(currencyKey: 'EUR', rate: '0.95');

        $this->assertSame('0.95', $exchangeRates->all()['EUR']->value());
    }

    public function testWithAddedRateMethodAcceptsIntAndFloat()
    {
        $exchangeRates = new ExchangeRates(base: 'CHF')
            ->withAddedRate(currencyKey: 'JPY', rate: 110)
            ->withAddedRate(currencyKey: 'EUR', rate: 0.96);

        $this->assertSame('110', $exchangeRates->all()['JPY']->value());
        $this->assertSame('0.96', $exchangeRates->all()['EUR']->value());
    }

    public function testWithAddedRateMethodThrowsInvalidArgumentExceptionIfRateIsZero()
    {
        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('Exchange rate [0] must be greater than zero');

        new ExchangeRates(base: 'CHF')->withAddedRate(currencyKey: 'EUR', rate: '0');
    }

    public function testWithDateMethod()
    {
        $date = new DateTimeImmutable('2026-12-02');

        $exchangeRates = new ExchangeRates(base: 'CHF', date: new DateTimeImmutable('2026-12-01'));
        $newExchangeRates = $exchangeRates->withDate(date: $date);

        $this->assertNotSame($exchangeRates, $newExchangeRates);
        $this->assertSame('2026-12-01', $exchangeRates->date()?->format('Y-m-d'));
        $this->assertSame($date, $newExchangeRates->date());
        $this->assertNull($newExchangeRates->withDate(date: null)->date());
    }

    public function testDateMethodReturnsSameDate()
    {
        $date = new DateTimeImmutable('2026-12-01');

        $exchangeRates = new ExchangeRates(base: 'CHF', date: $date);

        $this->assertInstanceOf(DateTimeImmutable::class, $exchangeRates->date());
        $this->assertSame($date, $exchangeRates->date());
    }

    public function testBaseMethod()
    {
        $this->assertSame('EUR', new ExchangeRates(base: 'EUR')->base());
    }

    public function testAllMethodReturnsRatesByCurrencyKey()
    {
        $rate = new NumberFactory()->createNumber(num: '0.96');

        $exchangeRates = new ExchangeRates(base: 'CHF', rates: ['EUR' => $rate, 'USD' => '1.12']);

        $this->assertSame(['EUR', 'USD'], array_keys($exchangeRates->all()));
        $this->assertSame($rate, $exchangeRates->all()['EUR']);
        $this->assertInstanceOf(NumberInterface::class, $exchangeRates->all()['USD']);
    }

    public function testHasMethod()
    {
        $exchangeRates = $this->createExchangeRates();

        // stored:
        $this->assertTrue($exchangeRates->has(from: 'CHF', to: 'EUR'));
        // inverse:
        $this->assertTrue($exchangeRates->has(from: 'EUR', to: 'CHF'));
        // cross:
        $this->assertTrue($exchangeRates->has(from: 'EUR', to: 'USD'));

        $this->assertFalse($exchangeRates->has(from: 'CHF', to: 'GBP'));
        $this->assertFalse($exchangeRates->has(from: 'GBP', to: 'EUR'));

        // case-sensitive, 'chf' is another currency:
        $this->assertFalse($exchangeRates->has(from: 'chf', to: 'EUR'));
        $this->assertFalse($exchangeRates->has(from: 'CHF', to: 'eur'));
        $this->assertFalse($exchangeRates->has(from: 'Eur', to: 'USD'));
    }

    public function testHasMethodReturnsTrueForSameCurrency()
    {
        $exchangeRates = $this->createExchangeRates();

        $this->assertTrue($exchangeRates->has(from: 'CHF', to: 'CHF'));
        $this->assertTrue($exchangeRates->has(from: 'EUR', to: 'EUR'));

        // also without a rate, as rate() returns 1:
        $this->assertTrue($exchangeRates->has(from: 'XYZ', to: 'XYZ'));
    }

    public function testRateMethodReturnsStoredRate()
    {
        $exchangeRates = $this->createExchangeRates();

        $exchangeRate = $exchangeRates->rate(from: 'CHF', to: 'EUR');

        $this->assertInstanceOf(ExchangeRateInterface::class, $exchangeRate);
        $this->assertSame('CHF', $exchangeRate->from());
        $this->assertSame('EUR', $exchangeRate->to());
        $this->assertSame($exchangeRates->all()['EUR'], $exchangeRate->rate());
    }

    public function testRateMethodReturnsInverseRate()
    {
        $exchangeRate = $this->createExchangeRates()->rate(from: 'EUR', to: 'CHF');

        // 1 / 0.96:
        $this->assertSame('EUR', $exchangeRate->from());
        $this->assertSame('CHF', $exchangeRate->to());
        $this->assertSame('1.0416666666666667', $exchangeRate->rate()->value());
    }

    public function testRateMethodReturnsCrossRate()
    {
        $exchangeRates = $this->createExchangeRates();

        // 1.12 / 0.96 and 0.96 / 1.12:
        $this->assertSame('1.1666666666666667', $exchangeRates->rate(from: 'EUR', to: 'USD')->rate()->value());
        $this->assertSame('0.8571428571428571', $exchangeRates->rate(from: 'USD', to: 'EUR')->rate()->value());
    }

    public function testRateMethodReturnsOneForSameCurrency()
    {
        $exchangeRates = $this->createExchangeRates();

        $this->assertSame('1', $exchangeRates->rate(from: 'EUR', to: 'EUR')->rate()->value());
        $this->assertSame('1', $exchangeRates->rate(from: 'XYZ', to: 'XYZ')->rate()->value());
    }

    public function testRateMethodHasDateOfTheRates()
    {
        $date = new DateTimeImmutable('2026-12-01');

        $exchangeRates = new ExchangeRates(base: 'CHF', rates: ['EUR' => '0.96', 'USD' => '1.12'], date: $date);

        $this->assertSame($date, $exchangeRates->rate(from: 'CHF', to: 'EUR')->date());
        $this->assertSame($date, $exchangeRates->rate(from: 'EUR', to: 'USD')->date());
        $this->assertSame($date, $exchangeRates->rate(from: 'EUR', to: 'EUR')->date());
    }

    public function testRateMethodThrowsExchangeRateNotFoundExceptionIfNoRate()
    {
        $this->expectException(ExchangeRateNotFoundException::class);
        $this->expectExceptionMessage('No exchange rate found from [CHF] to [GBP]');

        $this->createExchangeRates()->rate(from: 'CHF', to: 'GBP');
    }

    public function testRateMethodThrowsExchangeRateNotFoundExceptionIfKeyHasOtherCase()
    {
        $this->expectException(ExchangeRateNotFoundException::class);
        $this->expectExceptionMessage('No exchange rate found from [chf] to [EUR]');

        $this->createExchangeRates()->rate(from: 'chf', to: 'EUR');
    }

    private function createExchangeRates(): ExchangeRates
    {
        return new ExchangeRates(base: 'CHF', rates: ['EUR' => '0.96', 'USD' => '1.12']);
    }
}