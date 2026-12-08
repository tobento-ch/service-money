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

use Countable;
use IteratorAggregate;
use JsonSerializable;
use PHPUnit\Framework\TestCase;
use RoundingMode;
use Tobento\Service\Money\Number\Number;
use Tobento\Service\Money\Number\NumberInterface;
use Tobento\Service\Money\Number\Numbers;
use Tobento\Service\Money\Number\NumbersInterface;

class NumbersTest extends TestCase
{
    public function testThatImplementsInterfaces()
    {
        $numbers = new Numbers();

        $this->assertInstanceOf(NumbersInterface::class, $numbers);
        $this->assertInstanceOf(IteratorAggregate::class, $numbers);
        $this->assertInstanceOf(Countable::class, $numbers);
        $this->assertInstanceOf(JsonSerializable::class, $numbers);
    }

    public function testConstructorWithoutNumbers()
    {
        $numbers = new Numbers();

        $this->assertSame([], $numbers->all());
        $this->assertSame(0, $numbers->count());
    }

    public function testConstructorKeepsOrder()
    {
        $one = new Number('1');
        $two = new Number('2');

        $this->assertSame([$two, $one], new Numbers($two, $one)->all());
    }

    public function testWithAddedNumberMethod()
    {
        $one = new Number('1');
        $two = new Number('2');
        $three = new Number('3');

        $numbers = new Numbers($one);
        $newNumbers = $numbers->withAddedNumber($two, $three);

        $this->assertNotSame($numbers, $newNumbers);
        $this->assertSame([$one], $numbers->all());
        $this->assertSame([$one, $two, $three], $newNumbers->all());
    }

    public function testWithAddedNumberMethodKeepsEqualNumbers()
    {
        $numbers = new Numbers(new Number('1'))->withAddedNumber(new Number('1'));

        $this->assertCount(2, $numbers);
    }

    public function testWithoutNumberMethod()
    {
        $one = new Number('1');
        $two = new Number('2');
        $three = new Number('3');

        $numbers = new Numbers($one, $two, $three);
        $newNumbers = $numbers->withoutNumber($two);

        $this->assertNotSame($numbers, $newNumbers);
        $this->assertSame([$one, $two, $three], $numbers->all());
        $this->assertSame([$one, $three], $newNumbers->all());
    }

    public function testWithoutNumberMethodRemovesSameInstancesOnly()
    {
        $one = new Number('1');

        $numbers = new Numbers($one)->withoutNumber(new Number('1'));

        $this->assertSame([$one], $numbers->all());
    }

    public function testFilterMethodReindexes()
    {
        $one = new Number('1');
        $minusTwo = new Number('-2');
        $three = new Number('3');

        $numbers = new Numbers($one, $minusTwo, $three);
        $newNumbers = $numbers->filter(fn (NumberInterface $number): bool => $number->isPositive());

        $this->assertNotSame($numbers, $newNumbers);
        $this->assertCount(3, $numbers);
        $this->assertSame([$one, $three], $newNumbers->all());
    }

    public function testMapMethod()
    {
        $numbers = new Numbers(new Number('1.5'), new Number('2'));
        $newNumbers = $numbers->map(fn (NumberInterface $number): NumberInterface => $number->multiply(num: 2));

        $this->assertNotSame($numbers, $newNumbers);
        $this->assertSame(['1.5', '2'], $this->values($numbers));
        $this->assertSame(['3.0', '4'], $this->values($newNumbers));
    }

    public function testSumMethod()
    {
        $numbers = new Numbers(new Number('1.50'), new Number('-2'), new Number('3.25'));

        $this->assertInstanceOf(NumberInterface::class, $numbers->sum());
        $this->assertSame('2.75', $numbers->sum()->value());
    }

    public function testSumMethodIsExact()
    {
        $numbers = new Numbers(new Number('0.1'), new Number('0.2'));

        $this->assertSame('0.3', $numbers->sum()->value());
    }

    public function testSumMethodWithoutNumbersIsZero()
    {
        $this->assertSame('0', new Numbers()->sum()->value());
    }

    public function testMinMethod()
    {
        $minusTwo = new Number('-2');

        $numbers = new Numbers(new Number('1.50'), $minusTwo, new Number('3.25'));

        $this->assertSame($minusTwo, $numbers->min());
        $this->assertNull(new Numbers()->min());
    }

    public function testMinMethodReturnsFirstIfEqual()
    {
        $first = new Number('1.0');
        $second = new Number('1');

        $this->assertSame($first, new Numbers($first, $second)->min());
    }

    public function testMaxMethod()
    {
        $max = new Number('3.25');

        $numbers = new Numbers(new Number('1.50'), new Number('-2'), $max);

        $this->assertSame($max, $numbers->max());
        $this->assertNull(new Numbers()->max());
    }

    public function testMaxMethodReturnsFirstIfEqual()
    {
        $first = new Number('2.00');
        $second = new Number('2');

        $this->assertSame($first, new Numbers($first, $second)->max());
    }

    public function testAvgMethod()
    {
        $numbers = new Numbers(new Number('1.50'), new Number('-2'), new Number('3.25'));

        $this->assertInstanceOf(NumberInterface::class, $numbers->avg());
        $this->assertSame('0.9166666666666667', $numbers->avg()?->value());
        $this->assertSame('0.92', $numbers->avg(scale: 2)?->value());
        $this->assertSame('0.91', $numbers->avg(scale: 2, mode: RoundingMode::TowardsZero)?->value());
    }

    public function testAvgMethodWithoutNumbersIsNull()
    {
        $this->assertNull(new Numbers()->avg());
    }

    public function testFirstMethod()
    {
        $one = new Number('1');

        $this->assertSame($one, new Numbers($one, new Number('2'))->first());
        $this->assertNull(new Numbers()->first());
    }

    public function testAllMethodReturnsList()
    {
        $numbers = new Numbers(new Number('1'), new Number('2'));

        $this->assertTrue(array_is_list($numbers->all()));
    }

    public function testCountMethod()
    {
        $this->assertSame(2, new Numbers(new Number('1'), new Number('2'))->count());
        $this->assertCount(2, new Numbers(new Number('1'), new Number('2')));
    }

    public function testGetIteratorMethod()
    {
        $one = new Number('1');
        $two = new Number('2');

        $iterated = [];

        foreach (new Numbers($one, $two) as $key => $number) {
            $iterated[$key] = $number;
        }

        $this->assertSame([0 => $one, 1 => $two], $iterated);
    }

    public function testJsonSerializeMethod()
    {
        $numbers = new Numbers(new Number('1.50'), new Number('-2'));

        $this->assertSame(['1.50', '-2'], $numbers->jsonSerialize());
        $this->assertSame('["1.50","-2"]', json_encode($numbers));
    }

    /**
     * Returns the values of the numbers.
     *
     * @param Numbers $numbers
     * @return array<int, string>
     */
    private function values(Numbers $numbers): array
    {
        return array_map(fn (NumberInterface $number): string => $number->value(), $numbers->all());
    }
}