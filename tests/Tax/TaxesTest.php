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
use Tobento\Service\Money\Tax\Tax;
use Tobento\Service\Money\Tax\Taxes;
use Tobento\Service\Money\Tax\TaxesInterface;
use Tobento\Service\Money\Tax\TaxInterface;
use Countable;
use IteratorAggregate;
use JsonSerializable;

class TaxesTest extends TestCase
{
    public function testThatImplementsInterfaces()
    {
        $taxes = new Taxes();

        $this->assertInstanceOf(TaxesInterface::class, $taxes);
        $this->assertInstanceOf(IteratorAggregate::class, $taxes);
        $this->assertInstanceOf(Countable::class, $taxes);
        $this->assertInstanceOf(JsonSerializable::class, $taxes);
    }

    public function testConstructorIndexesById()
    {
        $standard = $this->tax(id: 1, rate: '8.1');
        $reduced = $this->tax(id: 'reduced', rate: '2.6');

        $this->assertSame([1 => $standard, 'reduced' => $reduced], new Taxes($standard, $reduced)->all());
    }

    public function testConstructorReplacesTaxWithSameId()
    {
        $replacing = $this->tax(id: '1', rate: '8.1');

        // '1' and 1 are the same id:
        $this->assertSame([1 => $replacing], new Taxes($this->tax(id: 1, rate: '7.7'), $replacing)->all());
    }

    public function testWithTaxesMethod()
    {
        $taxes = new Taxes($this->tax(id: 1, rate: '8.1'));
        $reduced = $this->tax(id: 2, rate: '2.6');

        $newTaxes = $taxes->withTaxes($reduced);

        $this->assertNotSame($taxes, $newTaxes);
        $this->assertSame([1], array_keys($taxes->all()));
        // replaces all taxes:
        $this->assertSame([2 => $reduced], $newTaxes->all());
        $this->assertSame(0, $taxes->withTaxes()->count());
    }

    public function testWithAddedTaxMethod()
    {
        $standard = $this->tax(id: 1, rate: '8.1');
        $taxes = new Taxes($standard);
        $reduced = $this->tax(id: 2, rate: '2.6');

        $newTaxes = $taxes->withAddedTax($reduced);

        $this->assertNotSame($taxes, $newTaxes);
        $this->assertSame(1, $taxes->count());
        $this->assertSame([1 => $standard, 2 => $reduced], $newTaxes->all());
    }

    public function testWithAddedTaxMethodReplacesTax()
    {
        $replacing = $this->tax(id: '1', rate: '8.1');

        // '1' and 1 are the same id, e.g. after a rate change:
        $taxes = new Taxes($this->tax(id: 1, rate: '7.7'))->withAddedTax($replacing);

        $this->assertSame([1 => $replacing], $taxes->all());
    }

    public function testWithoutTaxMethod()
    {
        $taxes = new Taxes($this->tax(id: 1, rate: '8.1'), $this->tax(id: 2, rate: '2.6'), $this->tax(id: 3, rate: '3.8'));

        // e.g. the ids from a database as strings:
        $newTaxes = $taxes->withoutTax(1, '3');

        $this->assertNotSame($taxes, $newTaxes);
        $this->assertSame(3, $taxes->count());
        $this->assertSame([2], array_keys($newTaxes->all()));
        // an unknown id is ignored:
        $this->assertSame(3, $taxes->withoutTax(4)->count());
    }

    public function testFilterMethod()
    {
        $taxes = new Taxes($this->tax(id: 1, rate: '8.1'), $this->tax(id: 2, rate: '2.6'), $this->tax(id: 3, rate: '0'));

        $newTaxes = $taxes->filter(fn (TaxInterface $tax): bool => !$tax->rate()->isZero());

        $this->assertNotSame($taxes, $newTaxes);
        $this->assertSame(3, $taxes->count());
        // the id keys are kept:
        $this->assertSame([1, 2], array_keys($newTaxes->all()));
    }

    public function testHasMethod()
    {
        $taxes = new Taxes($this->tax(id: 1, rate: '8.1'), $this->tax(id: 'reduced', rate: '2.6'));

        $this->assertTrue($taxes->has(1));
        // e.g. the id from a database as string:
        $this->assertTrue($taxes->has('1'));
        $this->assertTrue($taxes->has('reduced'));
        // ids are compared exactly:
        $this->assertFalse($taxes->has('Reduced'));
        $this->assertFalse($taxes->has(2));
    }

    public function testGetMethod()
    {
        $standard = $this->tax(id: 1, rate: '8.1');
        $taxes = new Taxes($standard);

        $this->assertSame($standard, $taxes->get(1));
        // e.g. the id from a database as string:
        $this->assertSame($standard, $taxes->get('1'));
        $this->assertNull($taxes->get(2));
    }

    public function testAllMethod()
    {
        $standard = $this->tax(id: 1, rate: '8.1');

        $this->assertSame([1 => $standard], new Taxes($standard)->all());
        $this->assertSame([], new Taxes()->all());
    }

    public function testToArrayMethod()
    {
        $taxes = new Taxes($this->tax(id: 1, rate: '8.1', name: 'Tax 8.1%'), $this->tax(id: 'reduced', rate: '2.6'));

        $this->assertSame(
            [
                1 => ['id' => 1, 'rate' => '8.1', 'name' => 'Tax 8.1%'],
                'reduced' => ['id' => 'reduced', 'rate' => '2.6', 'name' => ''],
            ],
            $taxes->toArray()
        );
    }

    public function testJsonSerializeMethod()
    {
        $taxes = new Taxes($this->tax(id: 1, rate: '8.1'), $this->tax(id: 2, rate: '2.6'));

        // indexed by id, so a JSON object:
        $this->assertSame('{"1":{"id":1,"rate":"8.1","name":""},"2":{"id":2,"rate":"2.6","name":""}}', json_encode($taxes));
    }

    public function testCountMethod()
    {
        $this->assertSame(2, new Taxes($this->tax(id: 1, rate: '8.1'), $this->tax(id: 2, rate: '2.6'))->count());
        $this->assertSame(0, new Taxes()->count());
    }

    public function testGetIteratorMethod()
    {
        $standard = $this->tax(id: 1, rate: '8.1');
        $reduced = $this->tax(id: 'reduced', rate: '2.6');

        $this->assertSame([1 => $standard, 'reduced' => $reduced], iterator_to_array(new Taxes($standard, $reduced)));
    }

    private function tax(int|string $id, string $rate, string $name = ''): Tax
    {
        return new Tax(id: $id, rate: new Number($rate), name: $name);
    }
}