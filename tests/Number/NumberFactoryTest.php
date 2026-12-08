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

namespace Tobento\Service\Money\Test\Number;

use PHPUnit\Framework\TestCase;
use Stringable;
use Tobento\Service\Money\Exception\InvalidNumberException;
use Tobento\Service\Money\Exception\NumberCreateException;
use Tobento\Service\Money\Number\Number;
use Tobento\Service\Money\Number\NumberFactory;
use Tobento\Service\Money\Number\NumberFactoryInterface;
use Tobento\Service\Money\Number\NumberInterface;

class NumberFactoryTest extends TestCase
{
    public function testThatImplementsInterfaces()
    {
        $this->assertInstanceOf(NumberFactoryInterface::class, new NumberFactory());
    }

    public function testCreateNumberMethodWithString()
    {
        $number = new NumberFactory()->createNumber(num: '49.90');

        $this->assertInstanceOf(NumberInterface::class, $number);
        $this->assertSame('49.90', $number->value());
    }

    public function testCreateNumberMethodWithInt()
    {
        $this->assertSame('12', new NumberFactory()->createNumber(num: 12)->value());
        $this->assertSame('-12', new NumberFactory()->createNumber(num: -12)->value());
        $this->assertSame('9223372036854775807', new NumberFactory()->createNumber(num: PHP_INT_MAX)->value());
    }

    public function testCreateNumberMethodWithStringable()
    {
        $stringable = new class () implements Stringable {
            public function __toString(): string
            {
                return '2.50';
            }
        };

        $this->assertSame('2.50', new NumberFactory()->createNumber(num: $stringable)->value());
    }

    public function testCreateNumberMethodReturnsSameNumber()
    {
        $number = new Number('1.5');

        $this->assertSame($number, new NumberFactory()->createNumber(num: $number));
    }

    public function testCreateNumberMethodWithFloat()
    {
        $numberFactory = new NumberFactory();

        $this->assertSame('0.1', $numberFactory->createNumber(num: 0.1)->value());
        $this->assertSame('1.5', $numberFactory->createNumber(num: 1.5)->value());
        $this->assertSame('-2.25', $numberFactory->createNumber(num: -2.25)->value());
        $this->assertSame('123.456789', $numberFactory->createNumber(num: 123.456789)->value());
        $this->assertSame('0', $numberFactory->createNumber(num: 0.0)->value());
        $this->assertSame('0', $numberFactory->createNumber(num: -0.0)->value());
    }

    public function testCreateNumberMethodWithFloatHidesFloatNoise()
    {
        // 0.1 + 0.2 is 0.30000000000000004 as float:
        $this->assertSame('0.3', new NumberFactory()->createNumber(num: 0.1 + 0.2)->value());
    }

    public function testCreateNumberMethodWithFloatInExponentNotation()
    {
        $numberFactory = new NumberFactory();

        $this->assertSame('100000000000000000000', $numberFactory->createNumber(num: 1.0E+20)->value());
        $this->assertSame('0.00001', $numberFactory->createNumber(num: 1.0E-5)->value());
        $this->assertSame('0.00000000000000000001', $numberFactory->createNumber(num: 1.0E-20)->value());
    }

    public function testCreateNumberMethodWithFloatIsIndependentOfLocale()
    {
        // a locale with a comma as decimal separator, e.g. on a German server:
        $previous = setlocale(LC_ALL, '0');
        $locale = setlocale(LC_ALL, 'de_DE.UTF-8', 'de_CH.UTF-8', 'de_DE', 'German_Switzerland', 'German');

        if ($locale === false) {
            $this->markTestSkipped('No locale with a comma as decimal separator is installed');
        }

        try {
            $this->assertSame('1.5', new NumberFactory()->createNumber(num: 1.5)->value());
            $this->assertSame('0.00001', new NumberFactory()->createNumber(num: 1.0E-5)->value());
        } finally {
            // reset, so other tests are not affected:
            setlocale(LC_ALL, $previous);
        }
    }

    public function testCreateNumberMethodThrowsNumberCreateExceptionIfInvalid()
    {
        $this->expectException(NumberCreateException::class);
        $this->expectExceptionMessage('Invalid number [abc]');

        new NumberFactory()->createNumber(num: 'abc');
    }

    public function testCreateNumberMethodThrowsNumberCreateExceptionIfInfinite()
    {
        $this->expectException(NumberCreateException::class);
        $this->expectExceptionMessage('Invalid number [-INF]');

        new NumberFactory()->createNumber(num: -INF);
    }

    public function testCreateNumberMethodThrowsNumberCreateExceptionIfNan()
    {
        $this->expectException(NumberCreateException::class);
        $this->expectExceptionMessage('Invalid number [NAN]');

        new NumberFactory()->createNumber(num: NAN);
    }

    public function testCreateNumberMethodThrowsNumberCreateExceptionWithPrevious()
    {
        try {
            new NumberFactory()->createNumber(num: '1,5');
        } catch (NumberCreateException $e) {
            $this->assertInstanceOf(InvalidNumberException::class, $e->getPrevious());
            $this->assertSame([], $e->data());
            return;
        }

        $this->fail('NumberCreateException was not thrown');
    }

    public function testCreateNumberFromMinorUnitsMethod()
    {
        $numberFactory = new NumberFactory();

        $this->assertInstanceOf(NumberInterface::class, $numberFactory->createNumberFromMinorUnits(amount: 1050, decimals: 2));
        $this->assertSame('10.50', $numberFactory->createNumberFromMinorUnits(amount: 1050, decimals: 2)->value());
        $this->assertSame('0.00', $numberFactory->createNumberFromMinorUnits(amount: 0, decimals: 2)->value());
    }

    public function testCreateNumberFromMinorUnitsMethodWithNegativeAmount()
    {
        // e.g. a refund:
        $this->assertSame('-10.50', new NumberFactory()->createNumberFromMinorUnits(amount: -1050, decimals: 2)->value());
    }

    public function testCreateNumberFromMinorUnitsMethodUsesDecimals()
    {
        $numberFactory = new NumberFactory();

        $this->assertSame('1050', $numberFactory->createNumberFromMinorUnits(amount: 1050, decimals: 0)->value());
        $this->assertSame('0.005', $numberFactory->createNumberFromMinorUnits(amount: 5, decimals: 3)->value());
        $this->assertSame('1.050', $numberFactory->createNumberFromMinorUnits(amount: 1050, decimals: 3)->value());
    }

    public function testCreateNumberFromMinorUnitsMethodWithIntLimits()
    {
        $numberFactory = new NumberFactory();

        $this->assertSame('92233720368547758.07', $numberFactory->createNumberFromMinorUnits(amount: PHP_INT_MAX, decimals: 2)->value());
        $this->assertSame('-92233720368547758.08', $numberFactory->createNumberFromMinorUnits(amount: PHP_INT_MIN, decimals: 2)->value());
    }

    public function testCreateNumberFromMinorUnitsMethodIsReverseOfToMinorUnits()
    {
        $number = new NumberFactory()->createNumberFromMinorUnits(amount: 4990, decimals: 2);

        $this->assertSame(4990, $number->toMinorUnits(decimals: 2));
    }

    public function testCreateNumberFromMinorUnitsMethodThrowsNumberCreateExceptionIfDecimalsAreNegative()
    {
        $this->expectException(NumberCreateException::class);
        $this->expectExceptionMessage('Decimals must be zero or greater');

        new NumberFactory()->createNumberFromMinorUnits(amount: 5, decimals: -1);
    }
}