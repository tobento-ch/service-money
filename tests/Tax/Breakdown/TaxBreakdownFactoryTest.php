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
use Tobento\Service\Money\Currency\Currency;
use Tobento\Service\Money\Exception\TaxBreakdownCreateException;
use Tobento\Service\Money\Number\Number;
use Tobento\Service\Money\Price\LinePrices;
use Tobento\Service\Money\Price\Price;
use Tobento\Service\Money\Price\PriceFactory;
use Tobento\Service\Money\Tax\Breakdown\GrossTaxBreakdownStrategy;
use Tobento\Service\Money\Tax\Breakdown\TaxBreakdownFactory;
use Tobento\Service\Money\Tax\Breakdown\TaxBreakdownFactoryInterface;
use Tobento\Service\Money\Tax\Breakdown\TaxBreakdownInterface;
use Tobento\Service\Money\Tax\Breakdown\TaxBreakdownItem;
use Tobento\Service\Money\Tax\CombinedTax;
use Tobento\Service\Money\Tax\NullTax;
use Tobento\Service\Money\Tax\Tax;

class TaxBreakdownFactoryTest extends TestCase
{
    public function testThatImplementsInterfaces()
    {
        $this->assertInstanceOf(TaxBreakdownFactoryInterface::class, new TaxBreakdownFactory());
    }

    public function testCreateTaxBreakdownMethod()
    {
        $item = $this->item();
        $breakdown = new TaxBreakdownFactory()->createTaxBreakdown('CHF', $item);

        $this->assertInstanceOf(TaxBreakdownInterface::class, $breakdown);
        $this->assertSame('CHF', $breakdown->currencyKey());
        $this->assertSame(['1|8.1' => $item], $breakdown->all());
    }

    public function testCreateTaxBreakdownMethodWithoutItems()
    {
        $this->assertSame(0, new TaxBreakdownFactory()->createTaxBreakdown('CHF')->count());
    }

    public function testCreateTaxBreakdownMethodThrowsTaxBreakdownCreateExceptionIfSameTaxTwice()
    {
        try {
            new TaxBreakdownFactory()->createTaxBreakdown('CHF', $this->item(), $this->item());
            $this->fail('No exception thrown');
        } catch (TaxBreakdownCreateException $e) {
            $this->assertSame('Duplicate tax breakdown item [1|8.1]', $e->getMessage());
            // only from the array, the items are in the code:
            $this->assertSame([], $e->data());
        }
    }

    public function testCreateTaxBreakdownFromArrayMethod()
    {
        $breakdown = new TaxBreakdownFactory()->createTaxBreakdownFromArray(breakdown: [
            'currency_key' => 'CHF',
            'items' => [
                ['tax' => ['id' => 1, 'rate' => '8.1', 'name' => 'Tax 8.1%'], 'parent' => null, 'net' => '36.08', 'gross' => '39.00'],
            ],
        ]);

        $this->assertInstanceOf(TaxBreakdownInterface::class, $breakdown);
        $this->assertSame('CHF', $breakdown->currencyKey());

        $item = $breakdown->all()['1|8.1'];

        $this->assertSame('Tax 8.1%', $item->tax()->name());
        $this->assertNull($item->parent());
        $this->assertSame('36.08', $item->net()->value());
        $this->assertSame('39.00', $item->gross()->value());
        $this->assertSame('2.92', $item->taxAmount()->value());
    }

    public function testCreateTaxBreakdownFromArrayMethodWithStoredStringIds()
    {
        $breakdown = new TaxBreakdownFactory()->createTaxBreakdownFromArray(breakdown: [
            'currency_key' => 'CHF',
            'items' => [
                ['tax' => ['id' => '1', 'rate' => '8.1'], 'parent' => null, 'net' => '10.00', 'gross' => '10.81'],
            ],
        ]);

        // the same key as with the int id 1:
        $this->assertSame(['1|8.1'], array_keys($breakdown->all()));
    }

    public function testCreateTaxBreakdownFromArrayMethodThrowsTaxBreakdownCreateExceptionIfSameTaxIdAsStringAndInt()
    {
        $this->expectException(TaxBreakdownCreateException::class);
        $this->expectExceptionMessage('Duplicate tax breakdown item [1|8.1]');

        // '1' and 1 are the same id:
        new TaxBreakdownFactory()->createTaxBreakdownFromArray(breakdown: [
            'currency_key' => 'CHF',
            'items' => [
                ['tax' => ['id' => 1, 'rate' => '8.1'], 'parent' => null, 'net' => '10.00', 'gross' => '10.81'],
                ['tax' => ['id' => '1', 'rate' => '8.1'], 'parent' => null, 'net' => '20.00', 'gross' => '21.62'],
            ],
        ]);
    }

    public function testCreateTaxBreakdownFromArrayMethodRestoresToArray()
    {
        $breakdown = $this->breakdown();

        // e.g. stored as JSON with an order:
        $array = json_decode(json_encode($breakdown), true);

        $this->assertSame($breakdown->toArray(), new TaxBreakdownFactory()->createTaxBreakdownFromArray(breakdown: $array)->toArray());
    }

    public function testCreateTaxBreakdownFromArrayMethodRestoresParentAndNullTax()
    {
        $array = json_decode(json_encode($this->breakdown()), true);

        $breakdown = new TaxBreakdownFactory()->createTaxBreakdownFromArray(breakdown: $array);

        $this->assertSame(['ch|9.1>1|8.1', 'ch|9.1>3|1', '2|2.6', '0|0'], array_keys($breakdown->all()));
        $this->assertInstanceOf(CombinedTax::class, $breakdown->all()['ch|9.1>1|8.1']->parent());
        $this->assertInstanceOf(NullTax::class, $breakdown->all()['0|0']->tax());
        // the net of the combined tax counted once:
        $this->assertSame('115.00', $breakdown->net()->value());
    }

    public function testCreateTaxBreakdownFromArrayMethodDoesNotUseStoredTaxAmount()
    {
        // the tax amount is gross minus net, a stored one is ignored:
        $breakdown = new TaxBreakdownFactory()->createTaxBreakdownFromArray(breakdown: [
            'currency_key' => 'CHF',
            'items' => [['tax' => ['id' => 1, 'rate' => '8.1'], 'net' => '10.00', 'gross' => '10.81', 'tax_amount' => '99.00']],
        ]);

        $this->assertSame('0.81', $breakdown->taxAmount()->value());
    }

    public function testCreateTaxBreakdownFromArrayMethodWithIntsAndNumbers()
    {
        $breakdown = new TaxBreakdownFactory()->createTaxBreakdownFromArray(breakdown: [
            'currency_key' => 'JPY',
            'items' => [['tax' => ['id' => 1, 'rate' => '8.1'], 'net' => 925, 'gross' => new Number('1000')]],
        ]);

        $this->assertSame('75', $breakdown->taxAmount()->value());
    }

    public function testCreateTaxBreakdownFromArrayMethodWithoutItems()
    {
        $factory = new TaxBreakdownFactory();

        $this->assertSame(0, $factory->createTaxBreakdownFromArray(breakdown: ['currency_key' => 'CHF'])->count());
        $this->assertSame(0, $factory->createTaxBreakdownFromArray(breakdown: ['currency_key' => 'CHF', 'items' => []])->count());
    }

    public function testCreateTaxBreakdownFromArrayMethodThrowsTaxBreakdownCreateExceptionWithData()
    {
        $tax = ['id' => 1, 'rate' => '8.1'];
        $invalidBreakdowns = [
            'missing currency' => ['items' => []],
            'empty currency' => ['currency_key' => ' ', 'items' => []],
            'currency not string' => ['currency_key' => 5],
            'items not array' => ['currency_key' => 'CHF', 'items' => 'x'],
            'item not array' => ['currency_key' => 'CHF', 'items' => ['x']],
            'item without tax' => ['currency_key' => 'CHF', 'items' => [['net' => '10.00', 'gross' => '10.81']]],
            'invalid tax' => ['currency_key' => 'CHF', 'items' => [['tax' => ['id' => 1, 'type' => 'unknown'], 'net' => '10.00', 'gross' => '10.81']]],
            'parent not array' => ['currency_key' => 'CHF', 'items' => [['tax' => $tax, 'parent' => 'ch', 'net' => '10.00', 'gross' => '10.81']]],
            'parent without taxes' => ['currency_key' => 'CHF', 'items' => [['tax' => $tax, 'parent' => $tax, 'net' => '10.00', 'gross' => '10.81']]],
            'missing net' => ['currency_key' => 'CHF', 'items' => [['tax' => $tax, 'gross' => '10.81']]],
            'invalid gross' => ['currency_key' => 'CHF', 'items' => [['tax' => $tax, 'net' => '10.00', 'gross' => '10,81']]],
            'net as float' => ['currency_key' => 'CHF', 'items' => [['tax' => $tax, 'net' => 10.5, 'gross' => '10.81']]],
            'same tax twice' => ['currency_key' => 'CHF', 'items' => [
                ['tax' => $tax, 'net' => '10.00', 'gross' => '10.81'],
                ['tax' => $tax, 'net' => '20.00', 'gross' => '21.62'],
            ]],
        ];

        foreach ($invalidBreakdowns as $name => $data) {
            try {
                new TaxBreakdownFactory()->createTaxBreakdownFromArray(breakdown: $data);
                $this->fail(sprintf('No exception thrown for [%s]', $name));
            } catch (TaxBreakdownCreateException $e) {
                // e.g. to log which stored data is invalid:
                $this->assertSame($data, $e->data(), $name);
            }
        }
    }

    public function testCreateTaxBreakdownFromLinePricesMethod()
    {
        $breakdown = $this->breakdown();

        $restored = new TaxBreakdownFactory()->createTaxBreakdownFromLinePrices(linePrices: $breakdown->toLinePrices(), currencyKey: 'CHF');

        $this->assertInstanceOf(TaxBreakdownInterface::class, $restored);
        $this->assertSame($breakdown->toArray(), $restored->toArray());
    }

    public function testCreateTaxBreakdownFromLinePricesMethodWithStoredPrices()
    {
        // e.g. tax totals stored as prices with an order:
        $array = json_decode(json_encode($this->breakdown()->toLinePrices()), true);
        $priceFactory = new PriceFactory(defaultCurrencyKey: 'CHF');
        $storedLinePrices = new LinePrices(prices: array_map(fn (array $price) => $priceFactory->createPriceFromArray(price: $price), $array));

        $restored = new TaxBreakdownFactory()->createTaxBreakdownFromLinePrices(linePrices: $storedLinePrices, currencyKey: 'CHF');

        $this->assertSame($this->breakdown()->toArray(), $restored->toArray());
    }

    public function testCreateTaxBreakdownFromLinePricesMethodWithoutLinePrices()
    {
        $breakdown = new TaxBreakdownFactory()->createTaxBreakdownFromLinePrices(linePrices: new LinePrices(), currencyKey: 'EUR');

        $this->assertSame('EUR', $breakdown->currencyKey());
        $this->assertSame(0, $breakdown->count());
    }

    public function testCreateTaxBreakdownFromLinePricesMethodThrowsTaxBreakdownCreateExceptionIfOtherCurrency()
    {
        $this->expectException(TaxBreakdownCreateException::class);
        $this->expectExceptionMessage('Tax breakdown price currency [CHF] is not [EUR]');

        new TaxBreakdownFactory()->createTaxBreakdownFromLinePrices(linePrices: $this->breakdown()->toLinePrices(), currencyKey: 'EUR');
    }

    public function testCreateTaxBreakdownFromLinePricesMethodThrowsTaxBreakdownCreateExceptionIfInvalidParent()
    {
        $tax = new Tax(id: 1, rate: new Number('8.1'));
        $invalidParents = ['ch', ['id' => 1, 'rate' => '8.1']];

        foreach ($invalidParents as $parent) {
            $price = new Price(gross: new Number('10.81'), net: new Number('10.00'), currencyKey: 'CHF', tax: $tax, type: 'tax', meta: ['tax_parent' => $parent]);

            try {
                new TaxBreakdownFactory()->createTaxBreakdownFromLinePrices(linePrices: new LinePrices(prices: [$price]), currencyKey: 'CHF');
                $this->fail('No exception thrown for '.json_encode($parent));
            } catch (TaxBreakdownCreateException $e) {
                $this->assertSame([], $e->data());
            }
        }
    }

    public function testCreateTaxBreakdownFromLinePricesMethodThrowsTaxBreakdownCreateExceptionIfSameTaxTwice()
    {
        $this->expectException(TaxBreakdownCreateException::class);
        $this->expectExceptionMessage('Duplicate tax breakdown item [1|8.1]');

        $tax = new Tax(id: 1, rate: new Number('8.1'));
        $linePrices = new LinePrices(prices: [
            new Price(gross: new Number('10.81'), net: new Number('10.00'), currencyKey: 'CHF', tax: $tax, type: 'tax'),
            new Price(gross: new Number('21.62'), net: new Number('20.00'), currencyKey: 'CHF', tax: $tax, type: 'tax'),
        ]);

        new TaxBreakdownFactory()->createTaxBreakdownFromLinePrices(linePrices: $linePrices, currencyKey: 'CHF');
    }

    private function item(): TaxBreakdownItem
    {
        return new TaxBreakdownItem(tax: new Tax(id: 1, rate: new Number('8.1')), net: new Number('10.00'), gross: new Number('10.81'));
    }

    private function breakdown(): TaxBreakdownInterface
    {
        $priceFactory = new PriceFactory(defaultCurrencyKey: 'CHF');
        $combinedTax = new CombinedTax('ch', new Tax(id: 1, rate: new Number('8.1'), name: 'Tax 8.1%'), new Tax(id: 3, rate: new Number('1.0')));

        return new GrossTaxBreakdownStrategy()->breakdown(
            prices: [
                $priceFactory->createPrice(gross: '109.10', net: '100.00', tax: $combinedTax),
                $priceFactory->createPrice(gross: '10.26', tax: new Tax(id: 2, rate: new Number('2.6'))),
                $priceFactory->createPrice(gross: '5.00'),
            ],
            currency: new Currency(key: 'CHF'),
        );
    }
}