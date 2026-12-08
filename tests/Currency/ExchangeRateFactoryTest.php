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

use DateTime;
use DateTimeImmutable;
use DateTimeZone;
use PHPUnit\Framework\TestCase;
use Stringable;
use Tobento\Service\Money\Currency\ExchangeRateFactory;
use Tobento\Service\Money\Currency\ExchangeRateFactoryInterface;
use Tobento\Service\Money\Currency\ExchangeRateInterface;
use Tobento\Service\Money\Exception\ExchangeRateCreateException;
use Tobento\Service\Money\Exception\InvalidArgumentException;
use Tobento\Service\Money\Number\NumberFactory;
use Tobento\Service\Money\Number\NumberInterface;

class ExchangeRateFactoryTest extends TestCase
{
    public function testThatImplementsInterfaces()
    {
        $this->assertInstanceOf(ExchangeRateFactoryInterface::class, new ExchangeRateFactory());
    }

    public function testConstructorWithNumberFactory()
    {
        // an own number factory, used for the rate:
        $numberFactory = new class () extends NumberFactory {
            public array $created = [];

            public function createNumber(NumberInterface|Stringable|string|int|float $num): NumberInterface
            {
                $this->created[] = $num;
                return parent::createNumber($num);
            }
        };

        new ExchangeRateFactory(numberFactory: $numberFactory)->createExchangeRate(from: 'CHF', to: 'EUR', rate: '0.96');

        $this->assertSame(['0.96'], $numberFactory->created);
    }

    public function testCreateExchangeRateMethod()
    {
        $exchangeRate = new ExchangeRateFactory()->createExchangeRate(from: 'CHF', to: 'EUR', rate: '0.96');

        $this->assertInstanceOf(ExchangeRateInterface::class, $exchangeRate);
        $this->assertSame('CHF', $exchangeRate->from());
        $this->assertSame('EUR', $exchangeRate->to());
        $this->assertSame('0.96', $exchangeRate->rate()->value());
        $this->assertNull($exchangeRate->date());
    }

    public function testCreateExchangeRateMethodWithRateAsNumberAndInt()
    {
        $exchangeRateFactory = new ExchangeRateFactory();

        $this->assertSame('0.96', $exchangeRateFactory->createExchangeRate(from: 'CHF', to: 'EUR', rate: new NumberFactory()->createNumber(num: '0.96'))->rate()->value());
        $this->assertSame('110', $exchangeRateFactory->createExchangeRate(from: 'CHF', to: 'JPY', rate: 110)->rate()->value());
    }

    public function testCreateExchangeRateMethodWithDateAsString()
    {
        $exchangeRate = new ExchangeRateFactory()->createExchangeRate(from: 'CHF', to: 'EUR', rate: '0.96', date: '2026-12-01T10:00:00+00:00');

        $this->assertInstanceOf(DateTimeImmutable::class, $exchangeRate->date());
        $this->assertSame('2026-12-01T10:00:00+00:00', $exchangeRate->date()?->format(DateTimeImmutable::ATOM));
    }

    public function testCreateExchangeRateMethodWithEmptyDateHasNoDate()
    {
        $exchangeRate = new ExchangeRateFactory()->createExchangeRate(from: 'CHF', to: 'EUR', rate: '0.96', date: '');

        // not the current time as of new DateTimeImmutable(''):
        $this->assertNull($exchangeRate->date());
    }

    public function testCreateExchangeRateMethodWithMutableDateKeepsDate()
    {
        $date = new DateTime('2026-12-01', new DateTimeZone('UTC'));

        $exchangeRate = new ExchangeRateFactory()->createExchangeRate(from: 'CHF', to: 'EUR', rate: '0.96', date: $date);

        // changing the passed date does not change the rate:
        $date->modify('+1 day');

        $this->assertInstanceOf(DateTimeImmutable::class, $exchangeRate->date());
        $this->assertSame('2026-12-01', $exchangeRate->date()?->format('Y-m-d'));
    }

    public function testCreateExchangeRateMethodThrowsExchangeRateCreateExceptionIfFromIsEmpty()
    {
        $this->expectException(ExchangeRateCreateException::class);
        $this->expectExceptionMessage('Exchange rate currency keys must not be empty');

        new ExchangeRateFactory()->createExchangeRate(from: '', to: 'EUR', rate: '0.96');
    }

    public function testCreateExchangeRateMethodThrowsExchangeRateCreateExceptionIfRateIsZero()
    {
        $this->expectException(ExchangeRateCreateException::class);
        $this->expectExceptionMessage('Exchange rate [0] must be greater than zero');

        new ExchangeRateFactory()->createExchangeRate(from: 'CHF', to: 'EUR', rate: '0');
    }

    public function testCreateExchangeRateMethodThrowsExchangeRateCreateExceptionIfRateIsInvalid()
    {
        $this->expectException(ExchangeRateCreateException::class);
        $this->expectExceptionMessage('Invalid number [abc]');

        new ExchangeRateFactory()->createExchangeRate(from: 'CHF', to: 'EUR', rate: 'abc');
    }

    public function testCreateExchangeRateMethodThrowsExchangeRateCreateExceptionIfDateIsInvalid()
    {
        $this->expectException(ExchangeRateCreateException::class);
        $this->expectExceptionMessage('Invalid date [not a date]');

        new ExchangeRateFactory()->createExchangeRate(from: 'CHF', to: 'EUR', rate: '0.96', date: 'not a date');
    }

    public function testCreateExchangeRateMethodThrowsExchangeRateCreateExceptionWithPrevious()
    {
        try {
            new ExchangeRateFactory()->createExchangeRate(from: 'CHF', to: 'EUR', rate: '0');
        } catch (ExchangeRateCreateException $e) {
            $this->assertInstanceOf(InvalidArgumentException::class, $e->getPrevious());
            return;
        }

        $this->fail('ExchangeRateCreateException was not thrown');
    }

    public function testCreateExchangeRateFromArrayMethod()
    {
        $exchangeRate = new ExchangeRateFactory()->createExchangeRateFromArray(exchangeRate: [
            'from' => 'CHF',
            'to' => 'EUR',
            'rate' => '0.96',
            'date' => '2026-12-01T10:00:00+00:00',
        ]);

        $this->assertInstanceOf(ExchangeRateInterface::class, $exchangeRate);
        $this->assertSame('CHF', $exchangeRate->from());
        $this->assertSame('EUR', $exchangeRate->to());
        $this->assertSame('0.96', $exchangeRate->rate()->value());
        $this->assertSame('2026-12-01T10:00:00+00:00', $exchangeRate->date()?->format(DateTimeImmutable::ATOM));
    }

    public function testCreateExchangeRateFromArrayMethodWithoutDate()
    {
        $exchangeRateFactory = new ExchangeRateFactory();

        $this->assertNull($exchangeRateFactory->createExchangeRateFromArray(exchangeRate: ['from' => 'CHF', 'to' => 'EUR', 'rate' => '0.96'])->date());
        $this->assertNull($exchangeRateFactory->createExchangeRateFromArray(exchangeRate: ['from' => 'CHF', 'to' => 'EUR', 'rate' => '0.96', 'date' => null])->date());
        $this->assertNull($exchangeRateFactory->createExchangeRateFromArray(exchangeRate: ['from' => 'CHF', 'to' => 'EUR', 'rate' => '0.96', 'date' => ''])->date());
    }

    public function testCreateExchangeRateFromArrayMethodWithRateAsFloat()
    {
        // e.g. decoded from the json of an api:
        $exchangeRate = new ExchangeRateFactory()->createExchangeRateFromArray(
            exchangeRate: json_decode('{"from":"CHF","to":"EUR","rate":0.96}', true),
        );

        $this->assertSame('0.96', $exchangeRate->rate()->value());
    }

    public function testCreateExchangeRateFromArrayMethodWithToArrayOfExchangeRate()
    {
        $exchangeRate = new ExchangeRateFactory()->createExchangeRate(
            from: 'CHF',
            to: 'EUR',
            rate: '0.96',
            date: new DateTimeImmutable('2026-12-01 10:00:00', new DateTimeZone('Europe/Zurich')),
        );

        $createdExchangeRate = new ExchangeRateFactory()->createExchangeRateFromArray(exchangeRate: $exchangeRate->toArray());

        $this->assertSame($exchangeRate->toArray(), $createdExchangeRate->toArray());
    }

    public function testCreateExchangeRateFromArrayMethodThrowsExchangeRateCreateExceptionIfToIsMissing()
    {
        $this->expectException(ExchangeRateCreateException::class);
        $this->expectExceptionMessage('Exchange rate requires from and to currency keys as strings');

        new ExchangeRateFactory()->createExchangeRateFromArray(exchangeRate: ['from' => 'CHF', 'rate' => '0.96']);
    }

    public function testCreateExchangeRateFromArrayMethodThrowsExchangeRateCreateExceptionIfRateIsMissing()
    {
        $this->expectException(ExchangeRateCreateException::class);
        $this->expectExceptionMessage('Invalid number [null]');

        new ExchangeRateFactory()->createExchangeRateFromArray(exchangeRate: ['from' => 'CHF', 'to' => 'EUR']);
    }

    public function testCreateExchangeRateFromArrayMethodThrowsExchangeRateCreateExceptionIfDateIsInvalidType()
    {
        $this->expectException(ExchangeRateCreateException::class);
        $this->expectExceptionMessage('Exchange rate date must be a string or a date');

        new ExchangeRateFactory()->createExchangeRateFromArray(exchangeRate: ['from' => 'CHF', 'to' => 'EUR', 'rate' => '0.96', 'date' => 5]);
    }

    public function testCreateExchangeRateFromArrayMethodThrowsExchangeRateCreateExceptionWithData()
    {
        $exchangeRate = ['from' => 'CHF', 'to' => 'EUR', 'rate' => '0'];

        try {
            new ExchangeRateFactory()->createExchangeRateFromArray(exchangeRate: $exchangeRate);
        } catch (ExchangeRateCreateException $e) {
            // the given data, e.g. to log which stored rate is invalid:
            $this->assertSame($exchangeRate, $e->data());
            $this->assertSame('Exchange rate [0] must be greater than zero', $e->getMessage());
            return;
        }

        $this->fail('ExchangeRateCreateException was not thrown');
    }

    public function testCreateExchangeRateMethodThrowsExchangeRateCreateExceptionWithoutData()
    {
        try {
            new ExchangeRateFactory()->createExchangeRate(from: 'CHF', to: 'EUR', rate: '0');
        } catch (ExchangeRateCreateException $e) {
            $this->assertSame([], $e->data());
            return;
        }

        $this->fail('ExchangeRateCreateException was not thrown');
    }
}