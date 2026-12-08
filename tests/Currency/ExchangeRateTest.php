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
use DateTimeZone;
use JsonSerializable;
use PHPUnit\Framework\TestCase;
use Tobento\Service\Money\Currency\ExchangeRate;
use Tobento\Service\Money\Currency\ExchangeRateInterface;
use Tobento\Service\Money\Exception\InvalidArgumentException;
use Tobento\Service\Money\Number\NumberFactory;
use Tobento\Service\Money\Number\NumberInterface;

class ExchangeRateTest extends TestCase
{
    public function testThatImplementsInterfaces()
    {
        $exchangeRate = new ExchangeRate(from: 'CHF', to: 'EUR', rate: $this->number('0.96'));

        $this->assertInstanceOf(ExchangeRateInterface::class, $exchangeRate);
        $this->assertInstanceOf(JsonSerializable::class, $exchangeRate);
    }

    public function testConstructorWithAllParameters()
    {
        $rate = $this->number('0.96');
        $date = new DateTimeImmutable('2026-12-01');

        $exchangeRate = new ExchangeRate(from: 'CHF', to: 'EUR', rate: $rate, date: $date);

        $this->assertSame('CHF', $exchangeRate->from());
        $this->assertSame('EUR', $exchangeRate->to());
        $this->assertSame($rate, $exchangeRate->rate());
        $this->assertSame($date, $exchangeRate->date());
    }

    public function testDefaultValues()
    {
        $exchangeRate = new ExchangeRate(from: 'CHF', to: 'EUR', rate: $this->number('0.96'));

        $this->assertNull($exchangeRate->date());
    }

    public function testConstructorAcceptsSameCurrency()
    {
        $exchangeRate = new ExchangeRate(from: 'CHF', to: 'CHF', rate: $this->number('1'));

        $this->assertSame('CHF', $exchangeRate->from());
        $this->assertSame('CHF', $exchangeRate->to());
    }

    public function testConstructorThrowsInvalidArgumentExceptionIfFromIsEmpty()
    {
        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('Exchange rate currency keys must not be empty');

        new ExchangeRate(from: '', to: 'EUR', rate: $this->number('0.96'));
    }

    public function testConstructorThrowsInvalidArgumentExceptionIfToIsWhitespaceOnly()
    {
        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('Exchange rate currency keys must not be empty');

        new ExchangeRate(from: 'CHF', to: ' ', rate: $this->number('0.96'));
    }

    public function testConstructorThrowsInvalidArgumentExceptionIfRateIsZero()
    {
        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('Exchange rate [0] must be greater than zero');

        new ExchangeRate(from: 'CHF', to: 'EUR', rate: $this->number('0'));
    }

    public function testConstructorThrowsInvalidArgumentExceptionIfRateIsNegative()
    {
        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('Exchange rate [-0.96] must be greater than zero');

        new ExchangeRate(from: 'CHF', to: 'EUR', rate: $this->number('-0.96'));
    }

    public function testRateMethodReturnsSameNumber()
    {
        $rate = $this->number('0.96');

        $exchangeRate = new ExchangeRate(from: 'CHF', to: 'EUR', rate: $rate);

        $this->assertInstanceOf(NumberInterface::class, $exchangeRate->rate());
        $this->assertSame($rate, $exchangeRate->rate());
    }

    public function testDateMethodReturnsSameDate()
    {
        $date = new DateTimeImmutable('2026-12-01');

        $exchangeRate = new ExchangeRate(from: 'CHF', to: 'EUR', rate: $this->number('0.96'), date: $date);

        $this->assertInstanceOf(DateTimeImmutable::class, $exchangeRate->date());
        $this->assertSame($date, $exchangeRate->date());
    }

    public function testInverseMethod()
    {
        $date = new DateTimeImmutable('2026-12-01');

        $exchangeRate = new ExchangeRate(from: 'CHF', to: 'EUR', rate: $this->number('0.96'), date: $date);
        $inverseRate = $exchangeRate->inverse();

        $this->assertInstanceOf(ExchangeRateInterface::class, $inverseRate);
        $this->assertNotSame($exchangeRate, $inverseRate);
        $this->assertSame('EUR', $inverseRate->from());
        $this->assertSame('CHF', $inverseRate->to());
        $this->assertSame('1.0416666666666667', $inverseRate->rate()->value());
        $this->assertSame($date, $inverseRate->date());

        // the original is unchanged:
        $this->assertSame('CHF', $exchangeRate->from());
        $this->assertSame('EUR', $exchangeRate->to());
        $this->assertSame('0.96', $exchangeRate->rate()->value());
    }

    public function testInverseMethodTwiceGivesTheRateAgain()
    {
        $exchangeRate = new ExchangeRate(from: 'CHF', to: 'EUR', rate: $this->number('0.96'));

        $this->assertSame('0.96', $exchangeRate->inverse()->inverse()->rate()->value());
    }

    public function testInverseMethodOfSameCurrency()
    {
        $exchangeRate = new ExchangeRate(from: 'CHF', to: 'CHF', rate: $this->number('1'));

        $this->assertSame('1', $exchangeRate->inverse()->rate()->value());
    }

    public function testToArrayMethod()
    {
        $exchangeRate = new ExchangeRate(
            from: 'CHF',
            to: 'EUR',
            rate: $this->number('0.96'),
            date: new DateTimeImmutable('2026-12-01 10:00:00', new DateTimeZone('UTC')),
        );

        $this->assertSame(
            ['from' => 'CHF', 'to' => 'EUR', 'rate' => '0.96', 'date' => '2026-12-01T10:00:00+00:00'],
            $exchangeRate->toArray()
        );
    }

    public function testToArrayMethodWithoutDate()
    {
        $exchangeRate = new ExchangeRate(from: 'CHF', to: 'EUR', rate: $this->number('0.96'));

        $this->assertNull($exchangeRate->toArray()['date']);
    }

    public function testToArrayMethodKeepsTimezoneOfDate()
    {
        $exchangeRate = new ExchangeRate(
            from: 'CHF',
            to: 'EUR',
            rate: $this->number('0.96'),
            date: new DateTimeImmutable('2026-12-01 10:00:00', new DateTimeZone('Europe/Zurich')),
        );

        $this->assertSame('2026-12-01T10:00:00+01:00', $exchangeRate->toArray()['date']);
    }

    public function testJsonSerializeMethod()
    {
        $exchangeRate = new ExchangeRate(from: 'CHF', to: 'EUR', rate: $this->number('0.96'), date: new DateTimeImmutable('2026-12-01'));

        $this->assertSame($exchangeRate->toArray(), $exchangeRate->jsonSerialize());
        $this->assertSame(json_encode($exchangeRate->toArray()), json_encode($exchangeRate));
    }

    private function number(string $value): NumberInterface
    {
        return new NumberFactory()->createNumber(num: $value);
    }
}