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

use Countable;
use IteratorAggregate;
use JsonSerializable;
use PHPUnit\Framework\TestCase;
use Tobento\Service\Money\Exception\CurrencyMismatchException;
use Tobento\Service\Money\Number\Number;
use Tobento\Service\Money\Price\LinePrices;
use Tobento\Service\Money\Price\LinePricesInterface;
use Tobento\Service\Money\Price\PriceFactory;
use Tobento\Service\Money\Price\PriceInterface;
use Tobento\Service\Money\Tax\Tax;

class LinePricesTest extends TestCase
{
    public function testThatImplementsInterfaces()
    {
        $linePrices = new LinePrices();

        $this->assertInstanceOf(LinePricesInterface::class, $linePrices);
        $this->assertInstanceOf(IteratorAggregate::class, $linePrices);
        $this->assertInstanceOf(Countable::class, $linePrices);
        $this->assertInstanceOf(JsonSerializable::class, $linePrices);
    }

    public function testConstructorWithoutPrices()
    {
        $this->assertSame([], new LinePrices()->all());
    }

    public function testConstructorWithPrices()
    {
        $penPrice = $this->price(gross: '9.00');
        $bookPrice = $this->price(gross: '12.00');

        $this->assertSame([$penPrice, $bookPrice], new LinePrices(prices: [$penPrice, $bookPrice])->all());
    }

    public function testConstructorKeepsKeys()
    {
        $freePrice = $this->price(gross: '4.50');
        $paidPrice = $this->price(gross: '9.00');

        $linePrices = new LinePrices(prices: ['free' => $freePrice, 'paid' => $paidPrice]);

        $this->assertSame(['free' => $freePrice, 'paid' => $paidPrice], $linePrices->all());
    }

    public function testConstructorKeepsIntAndMixedKeys()
    {
        $penPrice = $this->price(gross: '9.00');
        $bookPrice = $this->price(gross: '12.00');

        // e.g. numeric line keys:
        $this->assertSame([5 => $penPrice, 2 => $bookPrice], new LinePrices(prices: [5 => $penPrice, 2 => $bookPrice])->all());
        $this->assertSame(['pen' => $penPrice, 42 => $bookPrice], new LinePrices(prices: ['pen' => $penPrice, 42 => $bookPrice])->all());
    }

    public function testConstructorAcceptsPricesWithDifferentTaxes()
    {
        $reducedPrice = $this->price(gross: '10.00', tax: new Tax(id: 2, rate: new Number('2.6'), name: 'Reduced'));
        $standardPrice = $this->price(gross: '10.00', tax: new Tax(id: 1, rate: new Number('8.1'), name: 'Standard'));

        $this->assertSame(2, new LinePrices(prices: [$reducedPrice, $standardPrice])->count());
    }

    public function testConstructorThrowsCurrencyMismatchExceptionIfCurrenciesDiffer()
    {
        $this->expectException(CurrencyMismatchException::class);
        $this->expectExceptionMessage('Currency mismatch: expected [CHF] but got [EUR]');

        new LinePrices(prices: [$this->price(gross: '9.00'), $this->price(gross: '12.00', currencyKey: 'EUR')]);
    }

    public function testWithAddedMethod()
    {
        $penPrice = $this->price(gross: '9.00');
        $bookPrice = $this->price(gross: '12.00');
        $shippingPrice = $this->price(gross: '5.00');

        $linePrices = new LinePrices(prices: ['pen' => $penPrice, 'book' => $bookPrice]);
        $newLinePrices = $linePrices->withAdded(new LinePrices(prices: ['shipping' => $shippingPrice]));

        $this->assertNotSame($linePrices, $newLinePrices);
        $this->assertSame(['pen' => $penPrice, 'book' => $bookPrice], $linePrices->all());

        // the keys of the prices are kept, the added prices get the next int keys:
        $this->assertSame(['pen' => $penPrice, 'book' => $bookPrice, 0 => $shippingPrice], $newLinePrices->all());
    }

    public function testWithAddedMethodDoesNotReplacePricesWithSameKey()
    {
        $shippingItemPrice = $this->price(gross: '20.00');
        $shippingTotalPrice = $this->price(gross: '5.00');
        $feePrice = $this->price(gross: '2.00');

        $newLinePrices = new LinePrices(prices: ['shipping' => $shippingItemPrice, 3 => $feePrice])
            ->withAdded(new LinePrices(prices: ['shipping' => $shippingTotalPrice, 3 => $feePrice]));

        $this->assertSame(['shipping' => $shippingItemPrice, 3 => $feePrice, 4 => $shippingTotalPrice, 5 => $feePrice], $newLinePrices->all());
    }

    public function testWithAddedMethodWithSeveralAndEmptyLinePrices()
    {
        $penPrice = $this->price(gross: '9.00');
        $shippingPrice = $this->price(gross: '5.00');
        $feePrice = $this->price(gross: '2.00');

        $newLinePrices = new LinePrices()->withAdded(
            new LinePrices(prices: ['pen' => $penPrice]),
            new LinePrices(),
            new LinePrices(prices: [$shippingPrice, $feePrice]),
        );

        $this->assertSame([0 => $penPrice, 1 => $shippingPrice, 2 => $feePrice], $newLinePrices->all());
        $this->assertSame(0, new LinePrices()->withAdded()->count());
    }

    public function testWithAddedMethodThrowsCurrencyMismatchExceptionIfCurrenciesDiffer()
    {
        $this->expectException(CurrencyMismatchException::class);
        $this->expectExceptionMessage('Currency mismatch: expected [CHF] but got [EUR]');

        new LinePrices(prices: [$this->price(gross: '9.00')])
            ->withAdded(new LinePrices(prices: [$this->price(gross: '5.00', currencyKey: 'EUR')]));
    }

    public function testHasMethod()
    {
        $linePrices = new LinePrices(prices: ['pen' => $this->price(gross: '9.00'), 0 => $this->price(gross: '12.00')]);

        $this->assertTrue($linePrices->has(key: 'pen'));
        $this->assertTrue($linePrices->has(key: 0));
        $this->assertFalse($linePrices->has(key: 'book'));
        $this->assertFalse($linePrices->has(key: 'Pen'));
        $this->assertFalse(new LinePrices()->has(key: 0));
    }

    public function testGetMethod()
    {
        $penPrice = $this->price(gross: '9.00');

        $linePrices = new LinePrices(prices: ['pen' => $penPrice]);

        $this->assertSame($penPrice, $linePrices->get(key: 'pen'));
        $this->assertNull($linePrices->get(key: 'book'));
    }

    public function testToArrayMethod()
    {
        $penPrice = $this->price(gross: '9.00');
        $bookPrice = $this->price(gross: '12.00');

        $linePrices = new LinePrices(prices: ['pen' => $penPrice, 'book' => $bookPrice]);

        $this->assertSame(['pen' => $penPrice->toArray(), 'book' => $bookPrice->toArray()], $linePrices->toArray());
        $this->assertSame([], new LinePrices()->toArray());
    }

    public function testJsonSerializeMethod()
    {
        $linePrices = new LinePrices(prices: [$this->price(gross: '9.00')]);

        $this->assertSame($linePrices->toArray(), $linePrices->jsonSerialize());
        $this->assertSame(json_encode($linePrices->toArray()), json_encode($linePrices));
    }

    public function testCountMethod()
    {
        $this->assertSame(0, new LinePrices()->count());
        $this->assertSame(2, new LinePrices(prices: [$this->price(gross: '9.00'), $this->price(gross: '12.00')])->count());
        $this->assertCount(1, new LinePrices(prices: [$this->price(gross: '9.00')]));
    }

    public function testGetIteratorMethod()
    {
        $penPrice = $this->price(gross: '9.00');
        $bookPrice = $this->price(gross: '12.00');

        $iterated = [];

        foreach (new LinePrices(prices: ['pen' => $penPrice, 'book' => $bookPrice]) as $key => $price) {
            $iterated[$key] = $price;
        }

        $this->assertSame(['pen' => $penPrice, 'book' => $bookPrice], $iterated);
    }

    private function price(mixed ...$parameters): PriceInterface
    {
        return new PriceFactory(defaultCurrencyKey: 'CHF')->createPrice(...$parameters);
    }
}