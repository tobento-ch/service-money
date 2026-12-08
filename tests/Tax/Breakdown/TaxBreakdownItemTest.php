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

namespace Tobento\Service\Money\Test\Tax\Breakdown;

use PHPUnit\Framework\TestCase;
use Tobento\Service\Money\Number\Number;
use Tobento\Service\Money\Tax\Breakdown\TaxBreakdownItem;
use Tobento\Service\Money\Tax\Breakdown\TaxBreakdownItemInterface;
use Tobento\Service\Money\Tax\CombinedTax;
use Tobento\Service\Money\Tax\Tax;
use Tobento\Service\Money\Tax\TaxInterface;
use JsonSerializable;

class TaxBreakdownItemTest extends TestCase
{
    public function testThatImplementsInterfaces()
    {
        $item = $this->item();

        $this->assertInstanceOf(TaxBreakdownItemInterface::class, $item);
        $this->assertInstanceOf(JsonSerializable::class, $item);
    }

    public function testDefaultValues()
    {
        $this->assertNull($this->item()->parent());
    }

    public function testGetters()
    {
        $tax = $this->tax();
        $net = new Number('10.00');
        $gross = new Number('10.81');
        $parent = $this->combinedTax();

        $item = new TaxBreakdownItem(tax: $tax, net: $net, gross: $gross, parent: $parent);

        $this->assertInstanceOf(TaxInterface::class, $item->tax());
        $this->assertSame($tax, $item->tax());
        $this->assertSame($net, $item->net());
        $this->assertSame($gross, $item->gross());
        $this->assertInstanceOf(TaxInterface::class, $item->parent());
        $this->assertSame($parent, $item->parent());
    }

    public function testKeyMethod()
    {
        $this->assertSame('1|8.1', $this->item()->key());
    }

    public function testKeyMethodWithParent()
    {
        $item = new TaxBreakdownItem(tax: $this->tax(), net: new Number('100.00'), gross: new Number('108.10'), parent: $this->combinedTax());

        // the same tax of a combined tax is another item:
        $this->assertSame('ch|9.1>1|8.1', $item->key());
    }

    public function testKeyMethodIgnoresTrailingZerosOfRate()
    {
        $item = new TaxBreakdownItem(tax: new Tax(id: 1, rate: new Number('8.10')), net: new Number('10.00'), gross: new Number('10.81'));

        $this->assertSame('1|8.1', $item->key());
    }

    public function testTaxAmountMethod()
    {
        $this->assertSame('0.81', $this->item()->taxAmount()->value());
    }

    public function testTaxAmountMethodIsGrossMinusNet()
    {
        // not calculated from the rate, e.g. a rounded stored amount:
        $item = new TaxBreakdownItem(tax: $this->tax(), net: new Number('10.00'), gross: new Number('10.80'));

        $this->assertSame('0.80', $item->taxAmount()->value());
    }

    public function testTaxAmountMethodWithNegativeAmounts()
    {
        // e.g. a credit note:
        $item = new TaxBreakdownItem(tax: $this->tax(), net: new Number('-10.00'), gross: new Number('-10.81'));

        $this->assertSame('-0.81', $item->taxAmount()->value());
    }

    public function testToArrayMethod()
    {
        $this->assertSame(
            [
                'tax' => ['id' => 1, 'rate' => '8.1', 'name' => 'Tax 8.1%'],
                'parent' => null,
                'net' => '10.00',
                'gross' => '10.81',
                'tax_amount' => '0.81',
            ],
            $this->item()->toArray()
        );
    }

    public function testToArrayMethodWithParent()
    {
        $parent = $this->combinedTax();
        $item = new TaxBreakdownItem(tax: $this->tax(), net: new Number('100.00'), gross: new Number('108.10'), parent: $parent);

        $this->assertSame($parent->toArray(), $item->toArray()['parent']);
    }

    public function testJsonSerializeMethod()
    {
        $item = $this->item();

        $this->assertSame($item->toArray(), $item->jsonSerialize());
        $this->assertSame(json_encode($item->toArray()), json_encode($item));
    }

    private function tax(): Tax
    {
        return new Tax(id: 1, rate: new Number('8.1'), name: 'Tax 8.1%');
    }

    private function item(): TaxBreakdownItem
    {
        return new TaxBreakdownItem(tax: $this->tax(), net: new Number('10.00'), gross: new Number('10.81'));
    }

    private function combinedTax(): CombinedTax
    {
        return new CombinedTax('ch', $this->tax(), new Tax(id: 3, rate: new Number('1.0')));
    }
}