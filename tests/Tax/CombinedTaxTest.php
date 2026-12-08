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
use Tobento\Service\Money\Tax\CombinedTax;
use Tobento\Service\Money\Tax\NullTax;
use Tobento\Service\Money\Tax\Tax;
use Tobento\Service\Money\Tax\TaxesInterface;
use Tobento\Service\Money\Tax\TaxInterface;
use JsonSerializable;

class CombinedTaxTest extends TestCase
{
    public function testThatImplementsInterfaces()
    {
        $tax = $this->tax();

        $this->assertInstanceOf(TaxInterface::class, $tax);
        $this->assertInstanceOf(JsonSerializable::class, $tax);
    }

    public function testConstructorThrowsInvalidArgumentExceptionWithoutTaxes()
    {
        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('Combined tax requires at least one tax');

        new CombinedTax('ca');
    }

    public function testConstructorThrowsInvalidArgumentExceptionWithCombinedOrNullTax()
    {
        foreach ([$this->tax(), new NullTax()] as $invalidTax) {
            try {
                new CombinedTax('ca', $this->gst(), $invalidTax);
                $this->fail('No exception thrown for '.$invalidTax::class);
            } catch (InvalidArgumentException $e) {
                $this->assertSame('Combined tax must not contain combined or null taxes', $e->getMessage());
            }
        }
    }

    public function testConstructorThrowsInvalidArgumentExceptionWithSameIdTwice()
    {
        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('Combined tax ids must be unique, [1] given twice');

        new CombinedTax('ca', new Tax(id: 1, rate: new Number('5')), new Tax(id: 1, rate: new Number('7')));
    }

    public function testConstructorThrowsInvalidArgumentExceptionWithSameIdAsIntAndString()
    {
        $this->expectException(InvalidArgumentException::class);

        // the same id, not silently one tax less:
        new CombinedTax('ca', new Tax(id: 1, rate: new Number('5')), new Tax(id: '1', rate: new Number('7')));
    }

    public function testWithCompoundMethod()
    {
        $tax = $this->quebecTax();
        $newTax = $tax->withCompound('qst');

        $this->assertNotSame($tax, $newTax);
        $this->assertFalse($tax->isCompound($tax->taxes()->get('qst')));
        $this->assertTrue($newTax->isCompound($newTax->taxes()->get('qst')));
        $this->assertFalse($newTax->isCompound($newTax->taxes()->get('gst')));
    }

    public function testWithCompoundMethodReplacesCompoundTaxes()
    {
        $tax = $this->quebecTax()->withCompound('qst')->withCompound('gst');

        $this->assertTrue($tax->isCompound($tax->taxes()->get('gst')));
        $this->assertFalse($tax->isCompound($tax->taxes()->get('qst')));
        $this->assertSame('14.975', $tax->withCompound()->rate()->value());
    }

    public function testWithCompoundMethodWithIdAsString()
    {
        $tax = new CombinedTax('ca', new Tax(id: 1, rate: new Number('5')), new Tax(id: 2, rate: new Number('9.975')));

        // e.g. an id from a form, applies to the tax with the id 2:
        $this->assertSame('15.47375', $tax->withCompound('2')->rate()->value());
        $this->assertSame('15.47375', $tax->withCompound(2)->rate()->value());
    }

    public function testWithCompoundMethodThrowsInvalidArgumentExceptionIfUnknownId()
    {
        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('Combined tax has no tax with the id [hst]');

        $this->quebecTax()->withCompound('hst');
    }

    public function testWithNameMethod()
    {
        $tax = $this->tax();
        $newTax = $tax->withName('GST + PST');

        $this->assertNotSame($tax, $newTax);
        $this->assertSame('GST 5% + PST 7%', $tax->name());
        $this->assertSame('GST + PST', $newTax->name());
        $this->assertSame('GST 5% + PST 7%', $newTax->withName(null)->name());
    }

    public function testIdMethod()
    {
        $this->assertSame('ca', $this->tax()->id());
        $this->assertSame(5, new CombinedTax(5, $this->gst())->id());
    }

    public function testRateMethod()
    {
        // the sum of the rates:
        $this->assertSame('12', $this->tax()->rate()->value());
    }

    public function testRateMethodWithCompoundTax()
    {
        // 5 + 9.975 on 105:
        $this->assertSame('15.47375', $this->quebecTax()->withCompound('qst')->rate()->value());
        $this->assertSame('14.975', $this->quebecTax()->rate()->value());
    }

    public function testRateMethodWithThreeStackedTaxes()
    {
        $tax = new CombinedTax('x', new Tax(id: 'a', rate: new Number('5')), new Tax(id: 'b', rate: new Number('7')), new Tax(id: 'c', rate: new Number('2')));

        // 5 + 7 + 2:
        $this->assertSame('14', $tax->rate()->value());
        // 5 + 7 on 105 + 2 on 100:
        $this->assertSame('14.35', $tax->withCompound('b')->rate()->value());
        // 5 + 7 on 105 + 2 on 112.35:
        $this->assertSame('14.597', $tax->withCompound('b', 'c')->rate()->value());
        // 5 + 7 + 2 on 112:
        $this->assertSame('14.24', $tax->withCompound('c')->rate()->value());
    }

    public function testIdentityMethod()
    {
        $this->assertSame('ca|12', $this->tax()->identity());
        $this->assertSame('qc|15.47375', $this->quebecTax()->withCompound('qst')->identity());
    }

    public function testIdentityMethodIgnoresTrailingZeros()
    {
        $tax = new CombinedTax('ca', new Tax(id: 1, rate: new Number('5.00')), new Tax(id: 2, rate: new Number('7.50')));

        $this->assertSame('ca|12.5', $tax->identity());
    }

    public function testNameMethodLeavesOutEmptyNames()
    {
        $tax = new CombinedTax('ca', $this->gst(), new Tax(id: 'pst', rate: new Number('7')));

        // empty names are left out:
        $this->assertSame('GST 5%', $tax->name());
        $this->assertSame('', new CombinedTax('ca', new Tax(id: 1, rate: new Number('5')))->name());
    }

    public function testTaxesMethod()
    {
        $taxes = $this->tax()->taxes();

        $this->assertInstanceOf(TaxesInterface::class, $taxes);
        $this->assertSame(['gst', 'pst'], array_keys($taxes->all()));
    }

    public function testHasTaxesMethod()
    {
        $this->assertTrue($this->tax()->hasTaxes());
    }

    public function testIsCompoundMethod()
    {
        $tax = $this->quebecTax()->withCompound('qst');

        $this->assertTrue($tax->isCompound(new Tax(id: 'qst', rate: new Number('9.975'))));
        $this->assertFalse($tax->isCompound($this->gst()));
    }

    public function testTaxableAmountMethod()
    {
        $tax = $this->quebecTax()->withCompound('qst');
        $net = new Number('100');
        $previous = new Number('5');

        $this->assertSame($net, $tax->taxableAmount($tax->taxes()->get('gst'), $net, $previous));
        // the net plus the previous taxes:
        $this->assertSame('105', $tax->taxableAmount($tax->taxes()->get('qst'), $net, $previous)->value());
    }

    public function testToArrayMethod()
    {
        $this->assertSame(
            [
                'type' => 'combined',
                'id' => 'qc',
                'rate' => '15.47375',
                'name' => 'GST 5%',
                'taxes' => [
                    ['id' => 'gst', 'rate' => '5', 'name' => 'GST 5%', 'compound' => false],
                    ['id' => 'qst', 'rate' => '9.975', 'name' => '', 'compound' => true],
                ],
            ],
            $this->quebecTax()->withCompound('qst')->toArray()
        );
    }

    public function testJsonSerializeMethod()
    {
        $tax = $this->tax();

        $this->assertSame($tax->toArray(), $tax->jsonSerialize());
        $this->assertSame(json_encode($tax->toArray()), json_encode($tax));
    }

    private function gst(): Tax
    {
        return new Tax(id: 'gst', rate: new Number('5'), name: 'GST 5%');
    }

    private function tax(): CombinedTax
    {
        return new CombinedTax('ca', $this->gst(), new Tax(id: 'pst', rate: new Number('7'), name: 'PST 7%'));
    }

    private function quebecTax(): CombinedTax
    {
        return new CombinedTax('qc', $this->gst(), new Tax(id: 'qst', rate: new Number('9.975')));
    }
}