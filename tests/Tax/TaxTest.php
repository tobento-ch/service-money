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

namespace Tobento\Service\Money\Test\Tax;

use PHPUnit\Framework\TestCase;
use Tobento\Service\Money\Exception\InvalidArgumentException;
use Tobento\Service\Money\Number\Number;
use Tobento\Service\Money\Tax\Tax;
use Tobento\Service\Money\Tax\TaxesInterface;
use Tobento\Service\Money\Tax\TaxInterface;
use JsonSerializable;

class TaxTest extends TestCase
{
    public function testThatImplementsInterfaces()
    {
        $tax = $this->tax();

        $this->assertInstanceOf(TaxInterface::class, $tax);
        $this->assertInstanceOf(JsonSerializable::class, $tax);
    }

    public function testConstructorThrowsInvalidArgumentExceptionIfRateIsNegative()
    {
        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('Tax rate [-8.1] must not be negative');

        // e.g. a typo, every gross would be lower than its net:
        new Tax(id: 1, rate: new Number('-8.1'));
    }

    public function testConstructorAllowsZeroAndHighRates()
    {
        // e.g. a tax-exempt rate or an excise tax:
        $this->assertSame('0', new Tax(id: 1, rate: new Number('0'))->rate()->value());
        $this->assertSame('150', new Tax(id: 1, rate: new Number('150'))->rate()->value());
    }

    public function testDefaultValues()
    {
        $this->assertSame('', new Tax(id: 1, rate: new Number('8.1'))->name());
    }

    public function testGetters()
    {
        $rate = new Number('8.1');
        $tax = new Tax(id: 'standard', rate: $rate, name: 'Tax 8.1%');

        $this->assertSame('standard', $tax->id());
        $this->assertInstanceOf(Number::class, $tax->rate());
        $this->assertSame($rate, $tax->rate());
        $this->assertSame('Tax 8.1%', $tax->name());
    }

    public function testIdentityMethod()
    {
        $this->assertSame('1|8.1', $this->tax()->identity());
        $this->assertSame('standard|8.1', new Tax(id: 'standard', rate: new Number('8.1'))->identity());
    }

    public function testIdentityMethodIgnoresTrailingZeros()
    {
        $this->assertSame('1|8.1', new Tax(id: 1, rate: new Number('8.100'))->identity());
        $this->assertSame('1|8', new Tax(id: 1, rate: new Number('8.00'))->identity());
        // only after the decimal point:
        $this->assertSame('1|10', new Tax(id: 1, rate: new Number('10'))->identity());
    }

    public function testIdentityMethodIsSameForIdAsIntAndString()
    {
        // e.g. an id from a database column:
        $this->assertSame($this->tax()->identity(), new Tax(id: '1', rate: new Number('8.1'))->identity());
    }

    public function testIdentityMethodDiffersForOtherRate()
    {
        // e.g. after a rate change:
        $this->assertSame('1|7.7', new Tax(id: 1, rate: new Number('7.7'))->identity());
    }

    public function testTaxesMethodIsEmpty()
    {
        $taxes = $this->tax()->taxes();

        $this->assertInstanceOf(TaxesInterface::class, $taxes);
        $this->assertSame(0, $taxes->count());
    }

    public function testHasTaxesMethod()
    {
        $this->assertFalse($this->tax()->hasTaxes());
    }

    public function testTaxableAmountMethod()
    {
        $net = new Number('100');

        $this->assertSame($net, $this->tax()->taxableAmount($this->tax(), $net, new Number('5')));
    }

    public function testToArrayMethod()
    {
        $this->assertSame(['id' => 1, 'rate' => '8.1', 'name' => 'Tax 8.1%'], $this->tax()->toArray());
    }

    public function testToArrayMethodKeepsRateAsGiven()
    {
        // stored as given, the identity ignores the trailing zeros:
        $this->assertSame('8.10', new Tax(id: 1, rate: new Number('8.10'))->toArray()['rate']);
    }

    public function testJsonSerializeMethod()
    {
        $tax = $this->tax();

        $this->assertSame($tax->toArray(), $tax->jsonSerialize());
        $this->assertSame('{"id":1,"rate":"8.1","name":"Tax 8.1%"}', json_encode($tax));
    }

    private function tax(): Tax
    {
        return new Tax(id: 1, rate: new Number('8.1'), name: 'Tax 8.1%');
    }
}