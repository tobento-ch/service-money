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

use PHPUnit\Framework\TestCase;
use Tobento\Service\Money\Currency\Currency;
use Tobento\Service\Money\Currency\CurrencyConverter;
use Tobento\Service\Money\Currency\ExchangeRates;
use Tobento\Service\Money\Exception\PriceCreateException;
use Tobento\Service\Money\Number\Number;
use Tobento\Service\Money\Price\LinePrices;
use Tobento\Service\Money\Price\LinePricesInterface;
use Tobento\Service\Money\Price\PriceCalculator;
use Tobento\Service\Money\Price\PriceFactory;
use Tobento\Service\Money\Price\PriceFactoryInterface;
use Tobento\Service\Money\Price\PriceInterface;
use Tobento\Service\Money\Price\PricesFactory;
use Tobento\Service\Money\Price\PricesFactoryInterface;
use Tobento\Service\Money\Price\PricesInterface;
use Tobento\Service\Money\Price\Rule;
use Tobento\Service\Money\Tax\Tax;
use Tobento\Service\Money\Tax\Taxes;
use DateTimeImmutable;

class PricesFactoryTest extends TestCase
{
    public function testThatImplementsInterfaces()
    {
        $this->assertInstanceOf(PricesFactoryInterface::class, $this->factory());
    }

    public function testDefaultRules()
    {
        $rules = $this->factory()->rules();

        $this->assertSame(['active', 'quantity', 'date.from.to', 'currency', 'country', 'role'], array_keys($rules->all()));
    }

    public function testConstructorWithRules()
    {
        $rules = new Rule\Rules(new Rule\Quantity());
        $factory = new PricesFactory(priceFactory: $this->priceFactory(), rules: $rules);

        $this->assertSame($rules, $factory->rules());
    }

    public function testPriceFactoryMethod()
    {
        $priceFactory = $this->priceFactory();
        $factory = new PricesFactory(priceFactory: $priceFactory);

        $this->assertInstanceOf(PriceFactoryInterface::class, $factory->priceFactory());
        $this->assertSame($priceFactory, $factory->priceFactory());
    }

    public function testWithAddedRuleMethod()
    {
        $factory = $this->factory();
        $newFactory = $factory->withAddedRule(new Rule\Role(roleKey: 'business'));

        $this->assertNotSame($factory, $newFactory);
        $this->assertSame(6, $newFactory->rules()->count());

        $businessPrice = $this->price(gross: '9.00', roleKey: 'business');

        // the rule with the same key replaced, e.g. per request with the role of the user:
        $this->assertFalse($factory->createPrices($businessPrice)->has());
        $this->assertTrue($newFactory->createPrices($businessPrice)->has());
    }

    public function testWithoutRuleMethod()
    {
        $factory = $this->factory();
        $newFactory = $factory->withoutRule('active', 'date.from.to');

        $this->assertNotSame($factory, $newFactory);
        $this->assertSame(6, $factory->rules()->count());
        $this->assertSame(['quantity', 'currency', 'country', 'role'], array_keys($newFactory->rules()->all()));
    }

    public function testWithRulesMethod()
    {
        $rules = new Rule\Rules(new Rule\Quantity());
        $factory = $this->factory();
        $newFactory = $factory->withRules($rules);

        $this->assertNotSame($factory, $newFactory);
        $this->assertSame(6, $factory->rules()->count());
        $this->assertSame($rules, $newFactory->rules());
    }

    public function testWithCurrencyMethod()
    {
        $factory = $this->factory();
        $newFactory = $factory->withCurrency(currency: new Currency(key: 'EUR'));

        $this->assertNotSame($factory, $newFactory);

        $prices = $newFactory->createPrices($this->price(gross: '10.00'));

        // converted from the default currency:
        $this->assertSame('EUR', $prices->find()->currencyKey());
        $this->assertSame('9.50', $prices->find()->gross()->value());
        $this->assertSame('CHF', $factory->createPrices($this->price(gross: '10.00'))->find()->currencyKey());
    }

    public function testWithCurrencyMethodPrefersFixedPrices()
    {
        $chfPrice = $this->price(gross: '10.00');
        $eurPrice = $this->price(gross: '9.99', currencyKey: 'EUR');

        $prices = $this->factory()->withCurrency(currency: new Currency(key: 'EUR'))->createPrices($chfPrice, $eurPrice);

        // the fixed EUR price wins, also if the converted CHF price is cheaper:
        $this->assertSame($eurPrice, $prices->find());
    }

    public function testWithCurrencyMethodIgnoresOtherCurrencies()
    {
        $usdPrice = $this->price(gross: '1.00', currencyKey: 'USD');
        $chfPrice = $this->price(gross: '10.00');

        $prices = $this->factory()->withCurrency(currency: new Currency(key: 'EUR'))->createPrices($usdPrice, $chfPrice);

        // not compared as plain numbers, the USD price is not available:
        $this->assertSame('9.50', $prices->find()->gross()->value());
        $this->assertSame(1, $prices->filterAvailable()->count());
    }

    public function testCreatePricesMethod()
    {
        $regular = $this->price(gross: '10.00');
        $break = $this->price(gross: '9.00', quantity: 10);

        $prices = $this->factory()->createPrices($regular, $break);

        $this->assertInstanceOf(PricesInterface::class, $prices);
        $this->assertSame([$regular, $break], $prices->all());
        $this->assertSame($regular, $prices->find());
        $this->assertSame($break, $prices->find(quantity: 10));
    }

    public function testCreatePricesMethodWithFallback()
    {
        $prices = $this->factory()->createPrices();

        $fallback = $prices->find();

        $this->assertSame('fallback', $fallback->type());
        $this->assertSame('0', $fallback->gross()->value());
        $this->assertSame('CHF', $fallback->currencyKey());
        $this->assertFalse($prices->has());
    }

    public function testCreatePricesMethodWithFallbackInCurrency()
    {
        $fallback = $this->factory()->withCurrency(currency: new Currency(key: 'EUR'))->createPrices()->find();

        $this->assertSame('fallback', $fallback->type());
        $this->assertSame('EUR', $fallback->currencyKey());
    }

    public function testCreatePricesMethodDefaultRulesMatchOnlySafePrices()
    {
        $now = new DateTimeImmutable();
        $prices = $this->factory()->createPrices(
            $this->price(gross: '1.00', active: false),
            $this->price(gross: '2.00', from: $now->modify('+1 day')),
            $this->price(gross: '3.00', to: $now->modify('-1 day')),
            $this->price(gross: '4.00', countryKey: 'CH'),
            $this->price(gross: '5.00', roleKey: 'business'),
            $this->price(gross: '6.00', currencyKey: 'EUR'),
            $this->price(gross: '7.00', quantity: 10),
            $this->price(gross: '10.00'),
        );

        // without context only the active, valid, general price in the default currency for quantity 1:
        $this->assertSame('10.00', $prices->find()->gross()->value());
    }

    public function testCreatePricesMethodWithContextRules()
    {
        $prices = $this->factory()
            ->withAddedRule(new Rule\Country(countryKey: 'CH'), new Rule\Role(roleKey: 'business'))
            ->createPrices(
                $this->price(gross: '10.00'),
                $this->price(gross: '9.50', countryKey: 'CH'),
                $this->price(gross: '9.00', countryKey: 'DE'),
                $this->price(gross: '11.00', roleKey: 'business'),
            );

        // boosted by the matching rules, so preferred:
        $this->assertSame(2, $prices->filterAvailable()->count());
        $this->assertSame('9.50', $prices->find()->gross()->value());
    }

    public function testCreatePricesFromArrayMethod()
    {
        $prices = $this->factory()->createPricesFromArray(prices: [
            ['gross' => '10.00'],
            ['gross' => '9.00', 'quantity' => 10],
        ]);

        $this->assertInstanceOf(PricesInterface::class, $prices);
        $this->assertSame(2, $prices->count());
        $this->assertSame('9.00', $prices->find(quantity: 10)->gross()->value());
        $this->assertSame('fallback', $this->factory()->createPricesFromArray(prices: [])->find()->type());
    }

    public function testCreatePricesFromArrayMethodUsesThePriceFactory()
    {
        $priceFactory = $this->priceFactory()->withTaxes(taxes: new Taxes(new Tax(id: 1, rate: new Number('8.1'))));

        $prices = new PricesFactory(priceFactory: $priceFactory)->createPricesFromArray(prices: [['gross' => '10.81', 'tax_id' => 1]]);

        // the tax resolved by the taxes of the injected price factory:
        $this->assertSame('10', $prices->find()->net()->value());
    }

    public function testCreatePricesFromArrayMethodRestoresToArray()
    {
        $factory = $this->factory();
        $prices = $factory->createPrices($this->price(gross: '10.00'), $this->price(gross: '9.00', quantity: 10, percentage: '10'));

        $array = json_decode(json_encode($prices), true);

        $this->assertSame($prices->toArray(), $factory->createPricesFromArray(prices: $array)->toArray());
    }

    public function testCreatePricesFromArrayMethodThrowsPriceCreateExceptionIfEntryIsNotArray()
    {
        // not silently skipped, e.g. a broken sale price would charge the regular price:
        foreach (['sale' => 'invalid', 'empty' => null, 3 => 10] as $key => $entry) {
            try {
                $this->factory()->createPricesFromArray(prices: ['regular' => ['gross' => '10.00'], $key => $entry]);
                $this->fail(sprintf('No exception thrown for [%s]', $key));
            } catch (PriceCreateException $e) {
                $this->assertSame([$key => $entry], $e->data());
                $this->assertSame(sprintf('Invalid price at [%s], an array expected', $key), $e->getMessage());
            }
        }
    }

    public function testCreatePricesFromArrayMethodThrowsPriceCreateExceptionWithFailingEntry()
    {
        $entry = ['gross' => '10,00'];

        try {
            $this->factory()->createPricesFromArray(prices: [['gross' => '9.00'], $entry]);
            $this->fail('No exception thrown');
        } catch (PriceCreateException $e) {
            $this->assertSame($entry, $e->data());
        }
    }

    public function testCreateLinePricesFromArrayMethod()
    {
        $linePrices = $this->factory()->createLinePricesFromArray(linePrices: [
            'pen' => ['gross' => '10.00'],
            42 => ['gross' => '9.00'],
        ]);

        $this->assertInstanceOf(LinePricesInterface::class, $linePrices);
        // the keys are kept, e.g. the line keys:
        $this->assertSame(['pen', 42], array_keys($linePrices->all()));
        $this->assertSame('9.00', $linePrices->get(key: 42)?->gross()->value());
    }

    public function testCreateLinePricesFromArrayMethodWithoutLinePrices()
    {
        $this->assertSame(0, $this->factory()->createLinePricesFromArray(linePrices: [])->count());
    }

    public function testCreateLinePricesFromArrayMethodUsesThePriceFactory()
    {
        $priceFactory = $this->priceFactory()->withTaxes(taxes: new Taxes(new Tax(id: 1, rate: new Number('8.1'))));

        $linePrices = new PricesFactory(priceFactory: $priceFactory)->createLinePricesFromArray(linePrices: [['gross' => '10.81', 'tax_id' => 1]]);

        // the tax resolved by the taxes of the injected price factory:
        $this->assertSame('10', $linePrices->get(key: 0)?->net()->value());
    }

    public function testCreateLinePricesFromArrayMethodRestoresToArray()
    {
        $linePrices = new LinePrices(prices: ['a' => $this->price(gross: '10.00'), 'b' => $this->price(gross: '9.00')]);

        $array = json_decode(json_encode($linePrices), true);

        $this->assertSame($linePrices->toArray(), $this->factory()->createLinePricesFromArray(linePrices: $array)->toArray());
    }

    public function testCreateLinePricesFromArrayMethodThrowsPriceCreateExceptionIfEntryIsNotArray()
    {
        foreach (['tax' => 'invalid', 'empty' => null, 3 => 10] as $key => $entry) {
            try {
                $this->factory()->createLinePricesFromArray(linePrices: ['pen' => ['gross' => '10.00'], $key => $entry]);
                $this->fail(sprintf('No exception thrown for [%s]', $key));
            } catch (PriceCreateException $e) {
                $this->assertSame([$key => $entry], $e->data());
                $this->assertSame(sprintf('Invalid price at [%s], an array expected', $key), $e->getMessage());
            }
        }
    }

    public function testCreateLinePricesFromArrayMethodThrowsPriceCreateExceptionIfDifferentCurrencies()
    {
        $data = [['gross' => '10.00', 'currency_key' => 'CHF'], ['gross' => '9.00', 'currency_key' => 'EUR']];

        try {
            $this->factory()->createLinePricesFromArray(linePrices: $data);
            $this->fail('No exception thrown');
        } catch (PriceCreateException $e) {
            $this->assertSame($data, $e->data());
        }
    }

    private function factory(): PricesFactory
    {
        return new PricesFactory(priceFactory: $this->priceFactory());
    }

    private function priceFactory(): PriceFactory
    {
        $calculator = new PriceCalculator(currencyConverter: new CurrencyConverter(rates: new ExchangeRates(base: 'CHF', rates: ['EUR' => '0.95'])));

        return new PriceFactory(defaultCurrencyKey: 'CHF', calculator: $calculator);
    }

    private function price(mixed ...$parameters): PriceInterface
    {
        return $this->priceFactory()->createPrice(...$parameters);
    }
}