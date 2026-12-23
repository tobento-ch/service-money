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

use JsonSerializable;
use PHPUnit\Framework\TestCase;
use Tobento\Service\Money\Exception\InvalidArgumentException;
use Tobento\Service\Money\Number\Number;
use Tobento\Service\Money\Price\LinePrices;
use Tobento\Service\Money\Price\LinePricesInterface;
use Tobento\Service\Money\Price\PriceCalculator;
use Tobento\Service\Money\Price\PriceFactory;
use Tobento\Service\Money\Price\PriceInterface;
use Tobento\Service\Money\Price\SplitPrice;
use Tobento\Service\Money\Price\SplitPriceInterface;
use Tobento\Service\Money\Tax\MixedTax;
use Tobento\Service\Money\Tax\Tax;

class SplitPriceTest extends TestCase
{
    public function testThatImplementsInterfaces()
    {
        $price = $this->price(gross: '2.00');
        $splitPrice = new SplitPrice(price: $price, linePrices: new LinePrices(prices: [$price]));

        $this->assertInstanceOf(SplitPriceInterface::class, $splitPrice);
        $this->assertInstanceOf(JsonSerializable::class, $splitPrice);
    }

    public function testConstructorWithAllParameters()
    {
        $reducedPrice = $this->price(gross: '1.50', tax: $this->reducedTax());
        $standardPrice = $this->price(gross: '0.50', tax: $this->standardTax());
        $linePrices = new LinePrices(prices: [$reducedPrice, $standardPrice]);
        $price = new PriceCalculator()->sum($reducedPrice, $standardPrice);

        $splitPrice = new SplitPrice(price: $price, linePrices: $linePrices);

        $this->assertSame($price, $splitPrice->price());
        $this->assertSame($linePrices, $splitPrice->linePrices());
        $this->assertInstanceOf(LinePricesInterface::class, $splitPrice->linePrices());
    }

    public function testConstructorWithPriceItselfAsOnlyLinePrice()
    {
        // e.g. a fee with a tax of its own, not split:
        $price = $this->price(gross: '2.00', tax: $this->standardTax());

        $splitPrice = new SplitPrice(price: $price, linePrices: new LinePrices(prices: [$price]));

        $this->assertSame([$price], $splitPrice->linePrices()->all());
    }

    public function testPriceMethodMayHaveMixedTaxAndLinePricesHaveTheirTaxes()
    {
        $reducedPrice = $this->price(gross: '1.50', tax: $this->reducedTax());
        $standardPrice = $this->price(gross: '0.50', tax: $this->standardTax());
        $calculator = new PriceCalculator();

        $splitPrice = new SplitPrice(price: $calculator->sum($reducedPrice, $standardPrice), linePrices: new LinePrices(prices: [$reducedPrice, $standardPrice]));

        $this->assertInstanceOf(MixedTax::class, $splitPrice->price()->tax());
        $this->assertSame('2.00', $splitPrice->price()->gross()->value());

        // the line prices can be broken down by tax, the sum not:
        $taxBreakdown = $calculator->taxBreakdown(prices: $splitPrice->linePrices()->all());

        $this->assertSame(2, $taxBreakdown->count());
    }

    public function testConstructorThrowsInvalidArgumentExceptionWithoutLinePrices()
    {
        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('A split price needs at least one line price');

        new SplitPrice(price: $this->price(gross: '2.00'), linePrices: new LinePrices());
    }

    public function testConstructorThrowsInvalidArgumentExceptionIfLinePriceIsInOtherCurrency()
    {
        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('The line prices of a split price must be in its currency [CHF], got [EUR]');

        new SplitPrice(price: $this->price(gross: '2.00'), linePrices: new LinePrices(prices: [$this->price(gross: '2.00', currencyKey: 'EUR')]));
    }

    public function testToArrayMethod()
    {
        $reducedPrice = $this->price(gross: '1.50', tax: $this->reducedTax());
        $standardPrice = $this->price(gross: '0.50', tax: $this->standardTax());
        $price = new PriceCalculator()->sum($reducedPrice, $standardPrice);

        $splitPrice = new SplitPrice(price: $price, linePrices: new LinePrices(prices: ['pen' => $reducedPrice, 'book' => $standardPrice]));

        $this->assertSame([
            'price' => $price->toArray(),
            'line_prices' => ['pen' => $reducedPrice->toArray(), 'book' => $standardPrice->toArray()],
        ], $splitPrice->toArray());
    }

    public function testJsonSerializeMethod()
    {
        $price = $this->price(gross: '2.00');
        $splitPrice = new SplitPrice(price: $price, linePrices: new LinePrices(prices: [$price]));

        $this->assertSame($splitPrice->toArray(), $splitPrice->jsonSerialize());
        $this->assertSame(json_encode($splitPrice->toArray()), json_encode($splitPrice));
    }

    private function price(mixed ...$parameters): PriceInterface
    {
        return new PriceFactory(defaultCurrencyKey: 'CHF')->createPrice(...$parameters);
    }

    private function reducedTax(): Tax
    {
        return new Tax(id: 2, rate: new Number('2.6'), name: 'Reduced');
    }

    private function standardTax(): Tax
    {
        return new Tax(id: 1, rate: new Number('8.1'), name: 'Standard');
    }
}