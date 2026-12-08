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
use Tobento\Service\Money\Number\Number;
use Tobento\Service\Money\Tax\NullTax;
use Tobento\Service\Money\Tax\Tax;
use Tobento\Service\Money\Tax\TaxesInterface;
use Tobento\Service\Money\Tax\TaxInterface;
use JsonSerializable;

class NullTaxTest extends TestCase
{
    public function testThatImplementsInterfaces()
    {
        $tax = new NullTax();

        $this->assertInstanceOf(TaxInterface::class, $tax);
        $this->assertInstanceOf(JsonSerializable::class, $tax);
    }

    public function testGetters()
    {
        $tax = new NullTax();

        $this->assertSame(0, $tax->id());
        $this->assertSame('0', $tax->rate()->value());
        $this->assertSame('', $tax->name());
    }

    public function testIdentityMethod()
    {
        $this->assertSame('0|0', new NullTax()->identity());
    }

    public function testIdentityMethodDiffersFromZeroRateTax()
    {
        // no tax is not a tax with a rate of zero, e.g. a tax-exempt rate:
        $this->assertNotSame(new Tax(id: 5, rate: new Number('0'))->identity(), new NullTax()->identity());
    }

    public function testTaxesMethodIsEmpty()
    {
        $taxes = new NullTax()->taxes();

        $this->assertInstanceOf(TaxesInterface::class, $taxes);
        $this->assertSame(0, $taxes->count());
    }

    public function testHasTaxesMethod()
    {
        $this->assertFalse(new NullTax()->hasTaxes());
    }

    public function testTaxableAmountMethod()
    {
        $net = new Number('100');

        $this->assertSame($net, new NullTax()->taxableAmount(new NullTax(), $net, new Number('5')));
    }

    public function testToArrayMethod()
    {
        $this->assertSame(['id' => 0, 'rate' => '0', 'name' => ''], new NullTax()->toArray());
    }

    public function testJsonSerializeMethod()
    {
        $tax = new NullTax();

        $this->assertSame($tax->toArray(), $tax->jsonSerialize());
        $this->assertSame('{"id":0,"rate":"0","name":""}', json_encode($tax));
    }
}