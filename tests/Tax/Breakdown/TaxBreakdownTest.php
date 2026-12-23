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
use Tobento\Service\Money\Exception\InvalidArgumentException;
use Tobento\Service\Money\Number\Number;
use Tobento\Service\Money\Price\LinePricesInterface;
use Tobento\Service\Money\Price\PriceInterface;
use Tobento\Service\Money\Tax\Breakdown\TaxBreakdown;
use Tobento\Service\Money\Tax\Breakdown\TaxBreakdownInterface;
use Tobento\Service\Money\Tax\Breakdown\TaxBreakdownItem;
use Tobento\Service\Money\Tax\CombinedTax;
use Tobento\Service\Money\Tax\Tax;
use Countable;
use IteratorAggregate;
use JsonSerializable;

class TaxBreakdownTest extends TestCase
{
    public function testThatImplementsInterfaces()
    {
        $breakdown = new TaxBreakdown('CHF');

        $this->assertInstanceOf(TaxBreakdownInterface::class, $breakdown);
        $this->assertInstanceOf(IteratorAggregate::class, $breakdown);
        $this->assertInstanceOf(Countable::class, $breakdown);
        $this->assertInstanceOf(JsonSerializable::class, $breakdown);
    }

    public function testConstructorThrowsInvalidArgumentExceptionIfSameTaxTwice()
    {
        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('Duplicate tax breakdown item [1|8.1]');

        // not silently replaced, the first item would be missing in the totals:
        new TaxBreakdown('CHF', $this->item(), $this->item(net: '20.00', gross: '21.62'));
    }

    public function testConstructorThrowsInvalidArgumentExceptionIfSameTaxIdAsStringAndInt()
    {
        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('Duplicate tax breakdown item [1|8.1]');

        // '1' and 1 are the same id:
        new TaxBreakdown('CHF', $this->item(), $this->item(tax: new Tax(id: '1', rate: new Number('8.1'))));
    }

    public function testConstructorAllowsSameTaxOfAnotherParent()
    {
        $otherCombinedTax = new CombinedTax('de', new Tax(id: 1, rate: new Number('8.1')), new Tax(id: 4, rate: new Number('2.0')));

        $breakdown = new TaxBreakdown(
            'CHF',
            $this->item(),
            $this->item(parent: $this->combinedTax()),
            $this->item(parent: $otherCombinedTax),
        );

        // the key includes the parent:
        $this->assertSame(['1|8.1', 'ch|9.1>1|8.1', 'de|10.1>1|8.1'], array_keys($breakdown->all()));
    }

    public function testCurrencyKeyMethod()
    {
        $this->assertSame('EUR', new TaxBreakdown('EUR')->currencyKey());
    }

    public function testAllMethod()
    {
        $item = $this->item();
        $otherItem = $this->item(tax: new Tax(id: 2, rate: new Number('2.6')), net: '10.00', gross: '10.26');

        $breakdown = new TaxBreakdown('CHF', $item, $otherItem);

        // indexed by the item key:
        $this->assertSame(['1|8.1' => $item, '2|2.6' => $otherItem], $breakdown->all());
        $this->assertSame([], new TaxBreakdown('CHF')->all());
    }

    public function testNetMethod()
    {
        $breakdown = new TaxBreakdown(
            'CHF',
            $this->item(),
            $this->item(tax: new Tax(id: 2, rate: new Number('2.6')), net: '20.00', gross: '20.52'),
        );

        $this->assertSame('30.00', $breakdown->net()->value());
    }

    public function testNetMethodCountsNetOfCombinedTaxOnce()
    {
        $breakdown = $this->combinedBreakdown();

        // 100.00 of the combined tax shared by its two taxes, plus 10.00:
        $this->assertSame('110.00', $breakdown->net()->value());
    }

    public function testNetMethodWithoutItems()
    {
        $this->assertSame('0', new TaxBreakdown('CHF')->net()->value());
    }

    public function testGrossMethod()
    {
        $this->assertSame('119.36', $this->combinedBreakdown()->gross()->value());
        $this->assertSame('0', new TaxBreakdown('CHF')->gross()->value());
    }

    public function testTaxAmountMethod()
    {
        // 8.10 + 1.00 + 0.26:
        $this->assertSame('9.36', $this->combinedBreakdown()->taxAmount()->value());
        $this->assertSame('0', new TaxBreakdown('CHF')->taxAmount()->value());
    }

    public function testToLinePricesMethod()
    {
        $linePrices = new TaxBreakdown('CHF', $this->item())->toLinePrices();

        $this->assertInstanceOf(LinePricesInterface::class, $linePrices);
        $this->assertSame(1, $linePrices->count());

        $price = $linePrices->get(0);

        $this->assertInstanceOf(PriceInterface::class, $price);
        $this->assertSame('tax', $price->type());
        $this->assertSame('CHF', $price->currencyKey());
        $this->assertSame('10.00', $price->net()->value());
        $this->assertSame('10.81', $price->gross()->value());
        $this->assertSame('1|8.1', $price->tax()->identity());
        $this->assertSame([], $price->meta());
    }

    public function testToLinePricesMethodWithParentTax()
    {
        $linePrices = $this->combinedBreakdown()->toLinePrices();

        $this->assertSame(3, $linePrices->count());
        // the parent tax snapshot, e.g. to show GST of a combined tax:
        $this->assertSame($this->combinedTax()->toArray(), $linePrices->get(0)?->metaValue(key: 'tax_parent'));
        $this->assertNull($linePrices->get(2)?->metaValue(key: 'tax_parent'));
    }

    public function testToArrayMethod()
    {
        $item = $this->item();

        $this->assertSame(
            ['currency_key' => 'CHF', 'items' => [$item->toArray()]],
            new TaxBreakdown('CHF', $item)->toArray()
        );
        $this->assertSame(['currency_key' => 'CHF', 'items' => []], new TaxBreakdown('CHF')->toArray());
    }

    public function testToArrayMethodItemsAsList()
    {
        // a list for json, not keyed by the item key:
        $this->assertSame([0, 1, 2], array_keys($this->combinedBreakdown()->toArray()['items']));
    }

    public function testJsonSerializeMethod()
    {
        $breakdown = $this->combinedBreakdown();

        $this->assertSame($breakdown->toArray(), $breakdown->jsonSerialize());
        $this->assertSame(json_encode($breakdown->toArray()), json_encode($breakdown));
    }

    public function testCountMethod()
    {
        $this->assertSame(3, $this->combinedBreakdown()->count());
        $this->assertSame(0, count(new TaxBreakdown('CHF')));
    }

    public function testGetIteratorMethod()
    {
        $item = $this->item();
        $iterated = [];

        foreach (new TaxBreakdown('CHF', $item) as $key => $iteratedItem) {
            $iterated[$key] = $iteratedItem;
        }

        $this->assertSame(['1|8.1' => $item], $iterated);
    }

    private function item(mixed ...$parameters): TaxBreakdownItem
    {
        $parameters = [
            'tax' => new Tax(id: 1, rate: new Number('8.1')),
            'net' => '10.00',
            'gross' => '10.81',
            ...$parameters,
        ];

        return new TaxBreakdownItem(
            tax: $parameters['tax'],
            net: new Number($parameters['net']),
            gross: new Number($parameters['gross']),
            parent: $parameters['parent'] ?? null,
        );
    }

    private function combinedTax(): CombinedTax
    {
        return new CombinedTax('ch', new Tax(id: 1, rate: new Number('8.1')), new Tax(id: 3, rate: new Number('1.0')));
    }

    private function combinedBreakdown(): TaxBreakdown
    {
        return new TaxBreakdown(
            'CHF',
            $this->item(net: '100.00', gross: '108.10', parent: $this->combinedTax()),
            $this->item(tax: new Tax(id: 3, rate: new Number('1.0')), net: '100.00', gross: '101.00', parent: $this->combinedTax()),
            $this->item(tax: new Tax(id: 2, rate: new Number('2.6')), net: '10.00', gross: '10.26'),
        );
    }
}