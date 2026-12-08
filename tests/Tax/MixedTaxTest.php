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
use Tobento\Service\Money\Tax\MixedTax;
use Tobento\Service\Money\Tax\Tax;
use Tobento\Service\Money\Tax\TaxesInterface;
use Tobento\Service\Money\Tax\TaxInterface;
use JsonSerializable;

class MixedTaxTest extends TestCase
{
    public function testThatImplementsInterfaces()
    {
        $tax = new MixedTax();

        $this->assertInstanceOf(TaxInterface::class, $tax);
        $this->assertInstanceOf(JsonSerializable::class, $tax);
    }

    public function testGetters()
    {
        $tax = new MixedTax();

        $this->assertSame('mixed', $tax->id());
        // no single rate:
        $this->assertSame('0', $tax->rate()->value());
        $this->assertSame('', $tax->name());
    }

    public function testIdentityMethod()
    {
        $this->assertSame('mixed|0', new MixedTax()->identity());
    }

    public function testTaxesMethodIsEmpty()
    {
        $taxes = new MixedTax()->taxes();

        // the taxes of the sum are unknown:
        $this->assertInstanceOf(TaxesInterface::class, $taxes);
        $this->assertSame(0, $taxes->count());
    }

    public function testHasTaxesMethod()
    {
        $this->assertFalse(new MixedTax()->hasTaxes());
    }

    public function testTaxableAmountMethod()
    {
        $net = new Number('100');

        $this->assertSame($net, new MixedTax()->taxableAmount(new Tax(id: 1, rate: new Number('8.1')), $net, new Number('5')));
    }

    public function testToArrayMethod()
    {
        // with the type, so a stored snapshot is created as MixedTax again:
        $this->assertSame(['type' => 'mixed', 'id' => 'mixed', 'rate' => '0', 'name' => ''], new MixedTax()->toArray());
    }

    public function testJsonSerializeMethod()
    {
        $tax = new MixedTax();

        $this->assertSame($tax->toArray(), $tax->jsonSerialize());
        $this->assertSame('{"type":"mixed","id":"mixed","rate":"0","name":""}', json_encode($tax));
    }
}