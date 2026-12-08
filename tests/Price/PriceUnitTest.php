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

namespace Tobento\Service\Money\Test\Price;

use PHPUnit\Framework\TestCase;
use Tobento\Service\Money\Exception\InvalidArgumentException;
use Tobento\Service\Money\Number\Number;
use Tobento\Service\Money\Price\PriceUnit;
use Tobento\Service\Money\Price\PriceUnitInterface;
use JsonSerializable;

class PriceUnitTest extends TestCase
{
    public function testThatImplementsInterfaces()
    {
        $unit = $this->unit();

        $this->assertInstanceOf(PriceUnitInterface::class, $unit);
        $this->assertInstanceOf(JsonSerializable::class, $unit);
    }

    public function testConstructorThrowsInvalidArgumentExceptionIfSizeIsNotPositive()
    {
        foreach (['0', '0.00', '-250'] as $size) {
            try {
                new PriceUnit(size: new Number($size), per: new Number('100'));
                $this->fail(sprintf('No exception thrown for [%s]', $size));
            } catch (InvalidArgumentException $e) {
                $this->assertSame(sprintf('Price unit size [%s] must be greater than zero', $size), $e->getMessage());
            }
        }
    }

    public function testConstructorThrowsInvalidArgumentExceptionIfPerIsNotPositive()
    {
        foreach (['0', '-1'] as $per) {
            try {
                new PriceUnit(size: new Number('250'), per: new Number($per));
                $this->fail(sprintf('No exception thrown for [%s]', $per));
            } catch (InvalidArgumentException $e) {
                $this->assertSame(sprintf('Price unit per [%s] must be greater than zero', $per), $e->getMessage());
            }
        }
    }

    public function testDefaultValues()
    {
        $this->assertSame('', new PriceUnit(size: new Number('250'), per: new Number('100'))->label());
    }

    public function testGetters()
    {
        $size = new Number('250');
        $per = new Number('100');
        $unit = new PriceUnit(size: $size, per: $per, label: 'g');

        $this->assertSame($size, $unit->size());
        $this->assertSame($per, $unit->per());
        $this->assertSame('g', $unit->label());
    }

    public function testSmallSizeIsValid()
    {
        // e.g. 0.75 l per bottle:
        $this->assertSame('0.75', new PriceUnit(size: new Number('0.75'), per: new Number('1'), label: 'l')->size()->value());
    }

    public function testEqualsMethodReturnsTrue()
    {
        $this->assertTrue($this->unit()->equals($this->unit()));
    }

    public function testEqualsMethodReturnsTrueWithOtherScale()
    {
        // the same amounts, '250.00' is 250:
        $other = new PriceUnit(size: new Number('250.00'), per: new Number('100.0'), label: 'g');

        $this->assertTrue($this->unit()->equals($other));
    }

    public function testEqualsMethodReturnsFalse()
    {
        $unit = $this->unit();

        $this->assertFalse($unit->equals(new PriceUnit(size: new Number('500'), per: new Number('100'), label: 'g')));
        $this->assertFalse($unit->equals(new PriceUnit(size: new Number('250'), per: new Number('1'), label: 'g')));
        $this->assertFalse($unit->equals(new PriceUnit(size: new Number('250'), per: new Number('100'), label: 'ml')));
        // labels are compared exactly:
        $this->assertFalse($unit->equals(new PriceUnit(size: new Number('250'), per: new Number('100'), label: 'G')));
    }

    public function testToArrayMethod()
    {
        $this->assertSame(['size' => '250', 'per' => '100', 'label' => 'g'], $this->unit()->toArray());
    }

    public function testJsonSerializeMethod()
    {
        $unit = $this->unit();

        $this->assertSame($unit->toArray(), $unit->jsonSerialize());
        $this->assertSame('{"size":"250","per":"100","label":"g"}', json_encode($unit));
    }

    private function unit(): PriceUnit
    {
        return new PriceUnit(size: new Number('250'), per: new Number('100'), label: 'g');
    }
}