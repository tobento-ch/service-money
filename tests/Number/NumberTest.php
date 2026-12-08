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

use JsonSerializable;
use PHPUnit\Framework\TestCase;
use RoundingMode;
use Stringable;
use Tobento\Service\Money\Exception\InvalidArgumentException;
use Tobento\Service\Money\Exception\InvalidNumberException;
use Tobento\Service\Money\Exception\OverflowException;
use Tobento\Service\Money\Number\Number;
use Tobento\Service\Money\Number\NumberInterface;

class NumberTest extends TestCase
{
    public function testThatImplementsInterfaces()
    {
        $number = new Number('1');

        $this->assertInstanceOf(NumberInterface::class, $number);
        $this->assertInstanceOf(Stringable::class, $number);
        $this->assertInstanceOf(JsonSerializable::class, $number);
    }

    public function testConstructorWithStringAndInt()
    {
        $this->assertSame('12.50', new Number('12.50')->value());
        $this->assertSame('12', new Number(12)->value());
        $this->assertSame('-12', new Number(-12)->value());
        $this->assertSame('0', new Number(0)->value());
    }

    public function testConstructorWithIntLimits()
    {
        $this->assertSame('9223372036854775807', new Number(PHP_INT_MAX)->value());
        $this->assertSame('-9223372036854775808', new Number(PHP_INT_MIN)->value());
    }

    public function testConstructorCanonicalizesValue()
    {
        // leading zeros and plus sign:
        $this->assertSame('7.50', new Number('007.50')->value());
        $this->assertSame('5', new Number('+5')->value());

        // missing integer or fraction digits:
        $this->assertSame('0.5', new Number('.5')->value());
        $this->assertSame('-0.5', new Number('-.5')->value());
        $this->assertSame('1', new Number('1.')->value());

        // surrounding whitespace:
        $this->assertSame('1.5', new Number(' 1.5 ')->value());
    }

    public function testConstructorKeepsTrailingZeros()
    {
        // the decimals are kept, e.g. '49.90' of a price:
        $this->assertSame('49.90', new Number('49.90')->value());
        $this->assertSame('1.000', new Number('1.000')->value());
    }

    public function testConstructorHasNoNegativeZero()
    {
        $this->assertSame('0', new Number('-0')->value());
        $this->assertSame('0.00', new Number('-0.00')->value());
        $this->assertSame('0', new Number('-000')->value());
    }

    public function testConstructorThrowsInvalidNumberExceptionIfInvalid()
    {
        $invalidValues = ['', ' ', '-', '+', '.', '-.', 'abc', '1e5', '1E5', '1,5', '1.5.5', '--1', '+-1', '0x1A', '1 000', '½', '١٢', 'INF', 'NAN'];

        foreach ($invalidValues as $value) {
            try {
                new Number($value);
                $this->fail(sprintf('Value [%s] should be invalid', $value));
            } catch (InvalidNumberException $e) {
                $this->assertSame($value, $e->number());
            }
        }
    }

    public function testValueMethod()
    {
        $this->assertSame('-3.25', new Number('-3.25')->value());
    }

    public function testScaleMethod()
    {
        $this->assertSame(0, new Number('12')->scale());
        $this->assertSame(2, new Number('12.50')->scale());
        $this->assertSame(3, new Number('-0.125')->scale());
        $this->assertSame(0, new Number('1.')->scale());
    }

    public function testPlusMethod()
    {
        $this->assertSame('3.60', new Number('1.50')->plus(num: '2.1')->value());
        $this->assertSame('-0.5', new Number('1')->plus(num: '-1.5')->value());
        $this->assertSame('3', new Number('1')->plus(num: 2)->value());
        $this->assertSame('3.5', new Number('1')->plus(num: new Number('2.5'))->value());
    }

    public function testPlusMethodIsExact()
    {
        // not 0.30000000000000004 as with floats:
        $this->assertSame('0.3', new Number('0.1')->plus(num: '0.2')->value());
    }

    public function testPlusMethodWithLargeNumbers()
    {
        $this->assertSame('100000000000000000000.00', new Number('99999999999999999999.99')->plus(num: '0.01')->value());
    }

    public function testPlusMethodReturnsNewNumber()
    {
        $number = new Number('1');
        $newNumber = $number->plus(num: '1');

        $this->assertNotSame($number, $newNumber);
        $this->assertSame('1', $number->value());
        $this->assertSame('2', $newNumber->value());
    }

    public function testPlusMethodThrowsInvalidNumberExceptionIfInvalid()
    {
        $this->expectException(InvalidNumberException::class);

        new Number('1')->plus(num: 'abc');
    }

    public function testMinusMethod()
    {
        $this->assertSame('0.00', new Number('1')->minus(num: '1.00')->value());
        $this->assertSame('-1.5', new Number('1')->minus(num: '2.5')->value());
        $this->assertSame('3', new Number('1')->minus(num: -2)->value());
        $this->assertSame('0.1', new Number('0.3')->minus(num: '0.2')->value());
    }

    public function testMultiplyMethod()
    {
        $this->assertSame('3.375', new Number('1.5')->multiply(num: '2.25')->value());
        $this->assertSame('-6', new Number('-2')->multiply(num: 3)->value());
        $this->assertSame('6', new Number('-2')->multiply(num: -3)->value());
        $this->assertSame('0.00', new Number('49.90')->multiply(num: 0)->value());
    }

    public function testMultiplyMethodKeepsAllDecimals()
    {
        // the scale is the sum of both scales, nothing is cut off:
        $this->assertSame('0.0001', new Number('0.01')->multiply(num: '0.01')->value());
        $this->assertSame('53.94190', new Number('49.90')->multiply(num: '1.081')->value());
    }

    public function testDivideMethod()
    {
        $this->assertSame('2.5', new Number('10')->divide(num: '4')->value());
        $this->assertSame('-2.5', new Number('-10')->divide(num: 4)->value());
        $this->assertSame('2.5', new Number('-10')->divide(num: '-4')->value());
        $this->assertSame('0', new Number('0')->divide(num: '3')->value());
    }

    public function testDivideMethodWithDefaultScale()
    {
        $this->assertSame('0.3333333333333333', new Number('1')->divide(num: '3')->value());
        $this->assertSame('0.6666666666666667', new Number('2')->divide(num: '3')->value());
    }

    public function testDivideMethodStripsTrailingZeros()
    {
        $this->assertSame('1', new Number('1.00')->divide(num: '1')->value());
        $this->assertSame('0.5', new Number('1')->divide(num: '2')->value());
    }

    public function testDivideMethodWithScaleAndMode()
    {
        $this->assertSame('0.67', new Number('2')->divide(num: '3', scale: 2)->value());
        $this->assertSame('-0.67', new Number('-2')->divide(num: '3', scale: 2)->value());
        $this->assertSame('0.66', new Number('2')->divide(num: '3', scale: 2, mode: RoundingMode::TowardsZero)->value());
        $this->assertSame('1', new Number('2')->divide(num: '3', scale: 0)->value());
    }

    public function testDivideMethodRoundsHalfCorrectly()
    {
        // 0.125 exactly, not cut off before rounding:
        $this->assertSame('0.13', new Number('1')->divide(num: '8', scale: 2)->value());
        $this->assertSame('0.12', new Number('1')->divide(num: '8', scale: 2, mode: RoundingMode::HalfEven)->value());
    }

    public function testDivideMethodThrowsInvalidArgumentExceptionIfScaleIsNegative()
    {
        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('Precision must be zero or greater');

        new Number('1')->divide(num: '3', scale: -1);
    }

    public function testDivideMethodThrowsInvalidArgumentExceptionIfDividedByZero()
    {
        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('Cannot divide by zero');

        new Number('1')->divide(num: '0');
    }

    public function testDivideMethodThrowsInvalidArgumentExceptionIfDividedByZeroWithDecimals()
    {
        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('Cannot divide by zero');

        new Number('1')->divide(num: '-0.00');
    }

    public function testRoundMethod()
    {
        $this->assertSame('1.01', new Number('1.005')->round(precision: 2)->value());
        $this->assertSame('1.00', new Number('1.004')->round(precision: 2)->value());
        $this->assertSame('2', new Number('1.5')->round()->value());
        $this->assertSame('-2', new Number('-1.5')->round()->value());
    }

    public function testRoundMethodPadsDecimals()
    {
        $this->assertSame('1.20', new Number('1.2')->round(precision: 2)->value());
        $this->assertSame('5.00', new Number('5')->round(precision: 2)->value());
    }

    public function testRoundMethodWithModes()
    {
        $number = new Number('2.5');

        $this->assertSame('3', $number->round(mode: RoundingMode::HalfAwayFromZero)->value());
        $this->assertSame('2', $number->round(mode: RoundingMode::HalfEven)->value());
        $this->assertSame('2', $number->round(mode: RoundingMode::HalfTowardsZero)->value());
        $this->assertSame('3', $number->round(mode: RoundingMode::HalfOdd)->value());
        $this->assertSame('2', new Number('2.9')->round(mode: RoundingMode::TowardsZero)->value());
        $this->assertSame('3', new Number('2.1')->round(mode: RoundingMode::AwayFromZero)->value());
        $this->assertSame('-3', new Number('-2.1')->round(mode: RoundingMode::NegativeInfinity)->value());
        $this->assertSame('-2', new Number('-2.9')->round(mode: RoundingMode::PositiveInfinity)->value());
    }

    public function testRoundMethodHasNoNegativeZero()
    {
        $this->assertSame('0.00', new Number('-0.001')->round(precision: 2)->value());
        $this->assertSame('0', new Number('-0.4')->round()->value());
    }

    public function testRoundMethodThrowsInvalidArgumentExceptionIfPrecisionIsNegative()
    {
        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('Precision must be zero or greater');

        new Number('1')->round(precision: -1);
    }

    public function testRoundToStepMethod()
    {
        // e.g. Swiss rappen rounding to 0.05:
        $this->assertSame('1.05', new Number('1.025')->roundToStep(step: '0.05')->value());
        $this->assertSame('1.00', new Number('1.024')->roundToStep(step: '0.05')->value());
        $this->assertSame('1.10', new Number('1.08')->roundToStep(step: '0.05')->value());
        $this->assertSame('10', new Number('12')->roundToStep(step: '5')->value());
        $this->assertSame('15', new Number('12.5')->roundToStep(step: 5)->value());
    }

    public function testRoundToStepMethodWithNegativeNumberAndStep()
    {
        $this->assertSame('-1.05', new Number('-1.025')->roundToStep(step: '0.05')->value());
        // the step is used without sign:
        $this->assertSame('1.00', new Number('1.024')->roundToStep(step: '-0.05')->value());
    }

    public function testRoundToStepMethodWithMode()
    {
        $this->assertSame('1.00', new Number('1.049')->roundToStep(step: '0.05', mode: RoundingMode::TowardsZero)->value());
        $this->assertSame('1.05', new Number('1.001')->roundToStep(step: '0.05', mode: RoundingMode::AwayFromZero)->value());
    }

    public function testRoundToStepMethodThrowsInvalidArgumentExceptionIfStepIsZero()
    {
        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('Round step must not be zero');

        new Number('1')->roundToStep(step: '0.00');
    }

    public function testAllocateMethod()
    {
        $shares = new Number('100')->allocate(ratios: [1, 1, 1], precision: 2);

        $this->assertSame(['33.34', '33.33', '33.33'], $this->values($shares));
        $this->assertSame('100.00', $this->sum($shares));
    }

    public function testAllocateMethodKeepsKeysOfRatios()
    {
        $shares = new Number('10')->allocate(ratios: ['shipping' => '1', 'items' => '3'], precision: 2);

        $this->assertSame(['shipping' => '2.50', 'items' => '7.50'], $this->values($shares));
    }

    public function testAllocateMethodReturnsNumbers()
    {
        foreach (new Number('10')->allocate(ratios: [1, 1]) as $share) {
            $this->assertInstanceOf(NumberInterface::class, $share);
        }
    }

    public function testAllocateMethodGivesRemainderToLargestShare()
    {
        $shares = new Number('100')->allocate(ratios: [1, 2, 1], precision: 2);

        $this->assertSame(['25.00', '50.00', '25.00'], $this->values($shares));

        $shares = new Number('10')->allocate(ratios: [1, 3, 2], precision: 2);

        // 1.67 + 5.00 + 3.33 = 10.00, the remainder on the share of ratio 3:
        $this->assertSame(['1.67', '5.00', '3.33'], $this->values($shares));
        $this->assertSame('10.00', $this->sum($shares));
    }

    public function testAllocateMethodSumsUpExactlyForManyRatios()
    {
        foreach (['0.01', '0.10', '1.00', '99.99', '1000.00', '-49.90'] as $amount) {
            foreach ([[1, 1, 1], [1, 2, 3, 4, 5, 6, 7], ['0.1', '0.3', '0.6'], [3, 7]] as $ratios) {
                $shares = new Number($amount)->allocate(ratios: $ratios, precision: 2);

                $this->assertTrue(
                    new Number($this->sum($shares))->equals($amount),
                    sprintf('Shares of [%s] do not add up', $amount)
                );
            }
        }
    }

    public function testAllocateMethodGivesDifferenceOneUnitAtATime()
    {
        // not one share 0.43 and the others 0.33:
        $shares = new Number('10.00')->allocate(ratios: array_fill(0, 30, 1), precision: 2);

        $this->assertSame(array_merge(array_fill(0, 10, '0.34'), array_fill(0, 20, '0.33')), $this->values($shares));
        $this->assertSame('10.00', $this->sum($shares));

        // not one share 0.16 and the others 0.14:
        $shares = new Number('1.00')->allocate(ratios: array_fill(0, 7, 1), precision: 2);

        $this->assertSame(['0.15', '0.15', '0.14', '0.14', '0.14', '0.14', '0.14'], $this->values($shares));
    }

    public function testAllocateMethodGivesEarlierSharesMoreOnTie()
    {
        // e.g. the first installment gets the extra unit:
        $this->assertSame(['34', '34', '33'], $this->values(new Number('101')->allocate(ratios: [1, 1, 1], precision: 0)));
        $this->assertSame(['1', '1', '0'], $this->values(new Number('2')->allocate(ratios: [1, 1, 1], precision: 0)));
        $this->assertSame(['1', '0'], $this->values(new Number('1')->allocate(ratios: [1, 1], precision: 0)));
        $this->assertSame(['4', '1'], $this->values(new Number('5')->allocate(ratios: [7, 3], precision: 0)));
    }

    public function testAllocateMethodMatchesKnownAllocations()
    {
        // amount, ratios and shares, as of other money libraries:
        $examples = [
            ['100', [1, 1, 1], ['34', '33', '33']],
            ['101', [1, 1, 1], ['34', '34', '33']],
            ['5', [3, 7], ['2', '3']],
            ['5', [7, 3], ['4', '1']],
            ['5', [7, 3, 0], ['4', '1', '0']],
            ['5', [0, 7, 3], ['0', '4', '1']],
            ['5', [7, 0, 3], ['4', '0', '1']],
            ['5', [0, 0, 1], ['0', '0', '5']],
            ['5', [0, 3, 7], ['0', '2', '3']],
            ['0', [0, 0, 1], ['0', '0', '0']],
            ['2', [1, 1, 1], ['1', '1', '0']],
            ['1', [1, 1], ['1', '0']],
            ['1', ['0.33', '0.66'], ['0', '1']],
            ['101', [3, 7], ['30', '71']],
            ['101', [7, 3], ['71', '30']],
        ];

        foreach ($examples as [$amount, $ratios, $expected]) {
            $this->assertSame($expected, $this->values(new Number($amount)->allocate(ratios: $ratios, precision: 0)));
        }
    }

    public function testAllocateMethodSharesDifferAtMostOneUnitFromExactShares()
    {
        foreach (['10.00', '99.99', '0.07', '1234.56', '-10.00'] as $amount) {
            foreach ([array_fill(0, 30, 1), [1, 2, 3, 4, 5, 6, 7], ['0.1', '0.3', '0.6'], [3, 7], [2, -1]] as $ratios) {
                $total = $this->sum(array_map(fn (int|string $ratio): Number => new Number($ratio), $ratios));
                $shares = new Number($amount)->allocate(ratios: $ratios, precision: 2);

                foreach ($shares as $key => $share) {
                    $exact = new Number($amount)->multiply(num: $ratios[$key])->divide(num: $total);

                    $this->assertTrue(
                        $share->minus(num: $exact)->abs()->compare(num: '0.01') <= 0,
                        sprintf('Share [%s] of [%s] differs more than 0.01 from [%s]', $share->value(), $amount, $exact->value())
                    );
                }
            }
        }
    }

    public function testAllocateMethodRoundsByMode()
    {
        // 6.25 each, rounded half even to 6, the difference of 0.5 is less than one unit:
        $shares = new Number('12.5')->allocate(ratios: [1, 1], precision: 0, mode: RoundingMode::HalfEven);

        $this->assertSame('12.5', $this->sum($shares));
        $this->assertSame(['6.5', '6'], $this->values($shares));
    }

    public function testAllocateMethodGivesRestSmallerThanUnitToLargestShare()
    {
        // the number has more decimals than the precision:
        $shares = new Number('1.005')->allocate(ratios: [1, 2, 1], precision: 2);

        $this->assertSame('1.005', $this->sum($shares));
        $this->assertSame(['0.25', '0.505', '0.25'], $this->values($shares));
    }

    public function testAllocateMethodWithNegativeNumber()
    {
        $shares = new Number('-100')->allocate(ratios: [1, 1, 1], precision: 2);

        // e.g. a refund:
        $this->assertSame(['-33.34', '-33.33', '-33.33'], $this->values($shares));
    }

    public function testAllocateMethodWithNegativeRatio()
    {
        // e.g. a discount line of an order:
        $shares = new Number('100')->allocate(ratios: [2, -1], precision: 2);

        $this->assertSame(['200.00', '-100.00'], $this->values($shares));
    }

    public function testAllocateMethodWithZeroRatio()
    {
        $shares = new Number('100')->allocate(ratios: [0, 1], precision: 2);

        $this->assertSame(['0.00', '100.00'], $this->values($shares));
    }

    public function testAllocateMethodWithZeroNumber()
    {
        $shares = new Number('0')->allocate(ratios: [1, 2], precision: 2);

        $this->assertSame(['0.00', '0.00'], $this->values($shares));
    }

    public function testAllocateMethodWithoutPrecision()
    {
        $shares = new Number('1')->allocate(ratios: [1, 1, 1]);

        $this->assertSame(['0.3333333333333334', '0.3333333333333333', '0.3333333333333333'], $this->values($shares));
        $this->assertTrue(new Number($this->sum($shares))->equals('1'));
    }

    public function testAllocateMethodWithStep()
    {
        $shares = new Number('1.00')->allocate(ratios: [1, 1, 1], precision: 2, step: '0.05');

        // each share a multiple of 0.05, the earlier shares get more:
        $this->assertSame(['0.35', '0.35', '0.30'], $this->values($shares));
        $this->assertSame('1.00', $this->sum($shares));

        foreach ($shares as $share) {
            $this->assertTrue($share->roundToStep(step: '0.05')->equals($share));
        }
    }

    public function testAllocateMethodThrowsInvalidArgumentExceptionWithoutRatios()
    {
        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('Cannot allocate without ratios');

        new Number('1')->allocate(ratios: []);
    }

    public function testAllocateMethodThrowsInvalidArgumentExceptionIfTotalIsZero()
    {
        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('Cannot allocate by ratios with a zero total');

        new Number('1')->allocate(ratios: [1, -1]);
    }

    public function testAllocateMethodThrowsInvalidArgumentExceptionIfStepIsZero()
    {
        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('Allocate step must not be zero');

        new Number('1')->allocate(ratios: [1], step: '0');
    }

    public function testAllocateMethodThrowsInvalidArgumentExceptionIfNumberIsNoMultipleOfStep()
    {
        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('Number [1.02] is not a multiple of the step [0.05]');

        new Number('1.02')->allocate(ratios: [1, 1], precision: 2, step: '0.05');
    }

    public function testAllocateMethodThrowsInvalidArgumentExceptionIfPrecisionIsNegative()
    {
        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('Precision must be zero or greater');

        new Number('1')->allocate(ratios: [1], precision: -1);
    }

    public function testAllocateMethodThrowsInvalidNumberExceptionIfRatioIsInvalid()
    {
        $this->expectException(InvalidNumberException::class);

        new Number('1')->allocate(ratios: ['x']);
    }

    public function testAbsMethod()
    {
        $this->assertSame('1.50', new Number('-1.50')->abs()->value());
        $this->assertSame('1.50', new Number('1.50')->abs()->value());
        $this->assertSame('0', new Number('0')->abs()->value());
    }

    public function testNegateMethod()
    {
        $this->assertSame('-1.50', new Number('1.50')->negate()->value());
        $this->assertSame('1.5', new Number('-1.5')->negate()->value());
        $this->assertSame('0.00', new Number('0.00')->negate()->value());
    }

    public function testCompareMethod()
    {
        $this->assertSame(0, new Number('1.0')->compare(num: '1'));
        $this->assertSame(-1, new Number('-1')->compare(num: '1'));
        $this->assertSame(1, new Number('2')->compare(num: 1));
        $this->assertSame(1, new Number('0.10')->compare(num: new Number('0.09')));
    }

    public function testCompareMethodUsesAllDecimals()
    {
        $this->assertSame(1, new Number('2')->compare(num: '1.999999999999999999999'));
        $this->assertSame(-1, new Number('0.000000000000000000001')->compare(num: '0.000000000000000000002'));
    }

    public function testEqualsMethod()
    {
        $this->assertTrue(new Number('1.50')->equals(num: '1.5'));
        $this->assertTrue(new Number('0')->equals(num: '-0.00'));
        $this->assertTrue(new Number('2')->equals(num: 2));
        $this->assertFalse(new Number('1.50')->equals(num: '1.51'));
        $this->assertFalse(new Number('1')->equals(num: '-1'));
    }

    public function testIsZeroMethod()
    {
        $this->assertTrue(new Number('0')->isZero());
        $this->assertTrue(new Number('0.000')->isZero());
        $this->assertTrue(new Number('-0.00')->isZero());
        $this->assertFalse(new Number('0.001')->isZero());
        $this->assertFalse(new Number('-0.001')->isZero());
    }

    public function testIsNegativeMethod()
    {
        $this->assertTrue(new Number('-0.01')->isNegative());
        $this->assertFalse(new Number('0')->isNegative());
        $this->assertFalse(new Number('-0')->isNegative());
        $this->assertFalse(new Number('0.01')->isNegative());
    }

    public function testIsPositiveMethod()
    {
        $this->assertTrue(new Number('0.01')->isPositive());
        $this->assertFalse(new Number('0')->isPositive());
        $this->assertFalse(new Number('-0.01')->isPositive());
    }

    public function testToMinorUnitsMethod()
    {
        $this->assertSame(1234, new Number('12.34')->toMinorUnits(decimals: 2));
        $this->assertSame(-1234, new Number('-12.34')->toMinorUnits(decimals: 2));
        $this->assertSame(1200, new Number('12')->toMinorUnits(decimals: 2));
        $this->assertSame(12, new Number('12.4')->toMinorUnits(decimals: 0));
        $this->assertSame(0, new Number('0')->toMinorUnits(decimals: 2));
        $this->assertSame(0, new Number('-0.004')->toMinorUnits(decimals: 2));
    }

    public function testToMinorUnitsMethodRounds()
    {
        $this->assertSame(1235, new Number('12.345')->toMinorUnits(decimals: 2));
        $this->assertSame(1234, new Number('12.345')->toMinorUnits(decimals: 2, mode: RoundingMode::HalfEven));
        $this->assertSame(-1235, new Number('-12.345')->toMinorUnits(decimals: 2));
    }

    public function testToMinorUnitsMethodWithIntLimits()
    {
        $this->assertSame(PHP_INT_MAX, new Number('92233720368547758.07')->toMinorUnits(decimals: 2));
        $this->assertSame(PHP_INT_MIN, new Number('-92233720368547758.08')->toMinorUnits(decimals: 2));
    }

    public function testToMinorUnitsMethodThrowsOverflowExceptionIfTooLarge()
    {
        $this->expectException(OverflowException::class);
        $this->expectExceptionMessage('Number [92233720368547758.08] in minor units does not fit into an integer');

        new Number('92233720368547758.08')->toMinorUnits(decimals: 2);
    }

    public function testToMinorUnitsMethodThrowsOverflowExceptionIfTooSmall()
    {
        $this->expectException(OverflowException::class);

        new Number('-92233720368547758.09')->toMinorUnits(decimals: 2);
    }

    public function testToMinorUnitsMethodThrowsInvalidArgumentExceptionIfDecimalsAreNegative()
    {
        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('Precision must be zero or greater');

        new Number('1')->toMinorUnits(decimals: -1);
    }

    public function testToFloatMethod()
    {
        $this->assertSame(12.5, new Number('12.50')->toFloat());
        $this->assertSame(-0.1, new Number('-0.1')->toFloat());
        $this->assertSame(0.0, new Number('0')->toFloat());
    }

    public function testToStringMethod()
    {
        $this->assertSame('49.90', (string) new Number('49.90'));
        $this->assertSame('49.90', new Number('49.90')->__toString());
    }

    public function testJsonSerializeMethod()
    {
        $this->assertSame('49.90', new Number('49.90')->jsonSerialize());

        // a string, so no decimals are lost:
        $this->assertSame('{"amount":"49.90"}', json_encode(['amount' => new Number('49.90')]));
    }

    /**
     * Returns the values of the numbers.
     *
     * @param array<array-key, NumberInterface> $numbers
     * @return array<array-key, string>
     */
    private function values(array $numbers): array
    {
        return array_map(fn (NumberInterface $number): string => $number->value(), $numbers);
    }

    /**
     * Returns the sum of the numbers.
     *
     * @param array<array-key, NumberInterface> $numbers
     * @return string
     */
    private function sum(array $numbers): string
    {
        $sum = new Number('0');

        foreach ($numbers as $number) {
            $sum = $sum->plus(num: $number);
        }

        return $sum->value();
    }
}