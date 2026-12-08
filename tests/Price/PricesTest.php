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
use Tobento\Service\Money\Exception\PriceNotFoundException;
use Tobento\Service\Money\Number\Number;
use Tobento\Service\Money\Price\PriceCalculator;
use Tobento\Service\Money\Price\PriceFactory;
use Tobento\Service\Money\Price\PriceInterface;
use Tobento\Service\Money\Price\Prices;
use Tobento\Service\Money\Price\PricesInterface;
use Tobento\Service\Money\Price\Rule;
use Countable;
use IteratorAggregate;
use JsonSerializable;

class PricesTest extends TestCase
{
    public function testThatImplementsInterfaces()
    {
        $prices = new Prices();

        $this->assertInstanceOf(PricesInterface::class, $prices);
        $this->assertInstanceOf(IteratorAggregate::class, $prices);
        $this->assertInstanceOf(Countable::class, $prices);
        $this->assertInstanceOf(JsonSerializable::class, $prices);
    }

    public function testDefaultValues()
    {
        $prices = new Prices();

        $this->assertSame([], $prices->all());
        $this->assertSame(0, $prices->rules()->count());
        $this->assertNull($prices->fallback());
    }

    public function testConstructorWithPrices()
    {
        $regular = $this->price(gross: '10.00');
        $break = $this->price(gross: '9.00', quantity: 10);

        $this->assertSame([$regular, $break], new Prices($regular, $break)->all());
    }

    public function testConstructorWithKeyedPricesHasListKeys()
    {
        $prices = new Prices(...['a' => $this->price(gross: '10.00'), 'b' => $this->price(gross: '9.00')]);

        $this->assertSame([0, 1], array_keys($prices->all()));
    }

    public function testWithPricesMethod()
    {
        $fallback = $this->price(gross: '1.00');
        $prices = new Prices($this->price(gross: '10.00'))->withAddedRule(new Rule\Active())->withFallback($fallback);
        $price = $this->price(gross: '5.00');

        $newPrices = $prices->withPrices($price);

        $this->assertNotSame($prices, $newPrices);
        $this->assertSame(1, $prices->count());
        $this->assertSame([$price], $newPrices->all());
        // the rules and the fallback are kept:
        $this->assertSame(1, $newPrices->rules()->count());
        $this->assertSame($fallback, $newPrices->fallback());
    }

    public function testWithAddedPriceMethod()
    {
        $regular = $this->price(gross: '10.00');
        $break = $this->price(gross: '9.00', quantity: 10);
        $prices = new Prices($regular);

        $newPrices = $prices->withAddedPrice($break);

        $this->assertNotSame($prices, $newPrices);
        $this->assertSame([$regular], $prices->all());
        $this->assertSame([$regular, $break], $newPrices->all());
    }

    public function testWithoutPriceMethod()
    {
        $regular = $this->price(gross: '10.00');
        $break = $this->price(gross: '9.00', quantity: 10);
        $prices = new Prices($regular, $break);

        $newPrices = $prices->withoutPrice($regular);

        $this->assertNotSame($prices, $newPrices);
        $this->assertSame(2, $prices->count());
        $this->assertSame([$break], $newPrices->all());
    }

    public function testWithoutPriceMethodRemovesSameInstanceOnly()
    {
        $regular = $this->price(gross: '10.00');
        $prices = new Prices($regular);

        // an equal price, but another instance:
        $this->assertSame([$regular], $prices->withoutPrice($this->price(gross: '10.00'))->all());
    }

    public function testWithAddedRuleMethod()
    {
        $prices = new Prices();
        $newPrices = $prices->withAddedRule(new Rule\Active(), new Rule\Quantity());

        $this->assertNotSame($prices, $newPrices);
        $this->assertSame(0, $prices->rules()->count());
        $this->assertSame(2, $newPrices->rules()->count());
    }

    public function testWithAddedRuleMethodReplacesRuleWithSameKey()
    {
        $prices = new Prices()->withAddedRule(new Rule\Role(roleKey: 'guest'))->withAddedRule(new Rule\Role(roleKey: 'business'));

        $this->assertSame(1, $prices->rules()->count());
    }

    public function testWithoutRuleMethod()
    {
        $prices = new Prices()->withAddedRule(new Rule\Active(), new Rule\Quantity());
        $newPrices = $prices->withoutRule('active');

        $this->assertNotSame($prices, $newPrices);
        $this->assertSame(2, $prices->rules()->count());
        $this->assertFalse($newPrices->rules()->has('active'));
        $this->assertTrue($newPrices->rules()->has('quantity'));
    }

    public function testWithRulesMethod()
    {
        $rules = new Rule\Rules(new Rule\Active());
        $prices = new Prices()->withAddedRule(new Rule\Quantity());

        $newPrices = $prices->withRules($rules);

        $this->assertNotSame($prices, $newPrices);
        $this->assertTrue($prices->rules()->has('quantity'));
        $this->assertInstanceOf(Rule\RulesInterface::class, $newPrices->rules());
        $this->assertSame($rules, $newPrices->rules());
    }

    public function testWithFallbackMethod()
    {
        $fallback = $this->price(gross: '1.00');
        $prices = new Prices();
        $newPrices = $prices->withFallback($fallback);

        $this->assertNotSame($prices, $newPrices);
        $this->assertNull($prices->fallback());
        $this->assertInstanceOf(PriceInterface::class, $newPrices->fallback());
        $this->assertSame($fallback, $newPrices->fallback());
        $this->assertNull($newPrices->withFallback(null)->fallback());
    }

    public function testWithCurrencyMethod()
    {
        $prices = new Prices($this->price(gross: '10.00'));
        $newPrices = $prices->withCurrency(currency: new Currency(key: 'EUR'), calculator: $this->calculator());

        $this->assertNotSame($prices, $newPrices);
        $this->assertSame('CHF', $prices->find()->currencyKey());
        $this->assertSame('EUR', $newPrices->find()->currencyKey());
    }

    public function testWithCurrencyMethodConvertsAndRounds()
    {
        $prices = new Prices($this->price(gross: '10.01'))->withCurrency(
            currency: new Currency(key: 'EUR', roundingGross: new Number('0.05')),
            calculator: $this->calculator(),
        );

        // 10.01 * 0.95 = 9.5095, rounded by the currency:
        $this->assertSame('9.50', $prices->find()->gross()->value());
    }

    public function testWithCurrencyMethodKeepsFixedPrices()
    {
        $eurPrice = $this->price(gross: '9.99', currencyKey: 'EUR');
        $prices = new Prices($eurPrice)->withCurrency(currency: new Currency(key: 'EUR'), calculator: $this->calculator());

        // a price in the currency is a fixed price, returned as it is:
        $this->assertSame($eurPrice, $prices->find());
    }

    public function testWithCurrencyMethodConvertsFallback()
    {
        $prices = new Prices()->withFallback($this->price(gross: '10.00'))->withCurrency(currency: new Currency(key: 'EUR'), calculator: $this->calculator());

        $this->assertSame('EUR', $prices->find()->currencyKey());
    }

    public function testWithCurrencyMethodDoesNotConvertAll()
    {
        $prices = new Prices($this->price(gross: '10.00'))->withCurrency(currency: new Currency(key: 'EUR'), calculator: $this->calculator());

        // only the found prices:
        $this->assertSame('CHF', $prices->first()->currencyKey());
    }

    public function testFindMethod()
    {
        $regular = $this->price(gross: '10.00');
        $break = $this->price(gross: '9.00', quantity: 10);
        $prices = new Prices($regular, $break)->withAddedRule(new Rule\Quantity());

        $this->assertSame($regular, $prices->find());
        $this->assertSame($regular, $prices->find(quantity: 9));
        $this->assertSame($break, $prices->find(quantity: 10));
        $this->assertSame($break, $prices->find(quantity: 100));
    }

    public function testFindMethodReturnsCheapest()
    {
        $expensive = $this->price(gross: '12.00');
        $cheap = $this->price(gross: '10.00');

        $this->assertSame($cheap, new Prices($expensive, $cheap)->find());
    }

    public function testFindMethodComparesEffectivePrice()
    {
        $sale = $this->price(gross: '12.00', discountGross: '8.00');
        $regular = $this->price(gross: '10.00');

        $this->assertSame($sale, new Prices($regular, $sale)->find());
    }

    public function testFindMethodTakesFirstOfEqualPrices()
    {
        $first = $this->price(gross: '10.00', countryKey: 'CH');
        $second = $this->price(gross: '10.00', countryKey: 'DE');

        $this->assertSame($first, new Prices($first, $second)->find());
    }

    public function testFindMethodPrefersHighestPriority()
    {
        $cheap = $this->price(gross: '8.00');
        $preferred = $this->price(gross: '10.00', priority: 5);

        // a higher priority wins over a cheaper price:
        $this->assertSame($preferred, new Prices($cheap, $preferred)->find());
    }

    public function testFindMethodPrefersRuleBoost()
    {
        $guestPrice = $this->price(gross: '8.00');
        $businessPrice = $this->price(gross: '10.00', roleKey: 'business');
        $prices = new Prices($guestPrice, $businessPrice)->withAddedRule(new Rule\Role(roleKey: 'business'));

        // the price for the role is boosted, so it wins although more expensive:
        $this->assertSame($businessPrice, $prices->find());
        // the boost does not change the price:
        $this->assertSame(0, $prices->find()->priority());
    }

    public function testFindMethodWithType()
    {
        $regular = $this->price(gross: '10.00');
        $sale = $this->price(gross: '8.00', type: 'sale');
        $prices = new Prices($regular, $sale);

        $this->assertSame($regular, $prices->find(type: 'regular'));
        $this->assertSame($sale, $prices->find(type: 'sale'));
        $this->assertSame($sale, $prices->find());
    }

    public function testFindMethodWithTypeFallsBackToAnyType()
    {
        $sale = $this->price(gross: '8.00', type: 'sale');

        $this->assertSame($sale, new Prices($sale)->find(type: 'regular'));
    }

    public function testFindMethodWithAttributes()
    {
        $prices = new Prices($this->price(gross: '10.00'), $this->price(gross: '8.00', countryKey: 'DE'))
            ->withAddedRule(new Rule\Callback(key: 'country', callback: fn (PriceInterface $price, null|int $quantity, array $attributes): null|int =>
                $price->countryKey() === null || $price->countryKey() === ($attributes['country'] ?? null) ? 0 : null
            ));

        $this->assertSame('10.00', $prices->find(attributes: ['country' => 'CH'])->gross()->value());
        $this->assertSame('8.00', $prices->find(attributes: ['country' => 'DE'])->gross()->value());
    }

    public function testFindMethodReturnsFallback()
    {
        $fallback = $this->price(gross: '1.00');
        $prices = new Prices($this->price(gross: '10.00', active: false))->withAddedRule(new Rule\Active())->withFallback($fallback);

        $this->assertSame($fallback, $prices->find());
    }

    public function testFindMethodThrowsPriceNotFoundException()
    {
        $this->expectException(PriceNotFoundException::class);
        $this->expectExceptionMessage('No price available and no fallback price set');

        new Prices($this->price(gross: '10.00', active: false))->withAddedRule(new Rule\Active())->find();
    }

    public function testFindCheapestMethod()
    {
        $regular = $this->price(gross: '10.00');
        $break = $this->price(gross: '9.00', quantity: 10);
        $prices = new Prices($regular, $break)->withAddedRule(new Rule\Quantity());

        // any quantity, e.g. for "from CHF 9.00":
        $this->assertSame($break, $prices->findCheapest());
        $this->assertSame($regular, $prices->findCheapest(quantity: 1));
    }

    public function testFindCheapestMethodWithTypeAndFallback()
    {
        $fallback = $this->price(gross: '1.00');
        $prices = new Prices($this->price(gross: '8.00', type: 'sale'))->withFallback($fallback);

        $this->assertSame('8.00', $prices->findCheapest(type: 'regular')->gross()->value());
        $this->assertSame($fallback, new Prices()->withFallback($fallback)->findCheapest());
    }

    public function testFindCheapestMethodThrowsPriceNotFoundException()
    {
        $this->expectException(PriceNotFoundException::class);

        new Prices()->findCheapest();
    }

    public function testHasMethod()
    {
        $prices = new Prices($this->price(gross: '9.00', quantity: 10))->withAddedRule(new Rule\Quantity());

        $this->assertFalse($prices->has());
        $this->assertTrue($prices->has(quantity: 10));
        $this->assertTrue($prices->has(quantity: 10, type: 'regular'));
        $this->assertFalse($prices->has(quantity: 10, type: 'sale'));
    }

    public function testHasMethodIgnoresFallback()
    {
        $this->assertFalse(new Prices()->withFallback($this->price(gross: '1.00'))->has());
    }

    public function testFilterAvailableMethod()
    {
        $active = $this->price(gross: '10.00');
        $inactive = $this->price(gross: '8.00', active: false);
        $prices = new Prices($active, $inactive)->withAddedRule(new Rule\Active());

        $newPrices = $prices->filterAvailable();

        $this->assertNotSame($prices, $newPrices);
        $this->assertSame(2, $prices->count());
        $this->assertSame([$active], $newPrices->all());
    }

    public function testFilterAvailableMethodWithHighestPriority()
    {
        $low = $this->price(gross: '8.00');
        $high = $this->price(gross: '10.00', priority: 5);
        $alsoHigh = $this->price(gross: '11.00', priority: 5);
        $prices = new Prices($low, $high, $alsoHigh);

        $this->assertSame([$high, $alsoHigh], $prices->filterAvailable()->all());
        $this->assertSame([$low, $high, $alsoHigh], $prices->filterAvailable(highestPriority: false)->all());
    }

    public function testFilterAvailableMethodWithQuantityAndType()
    {
        $regular = $this->price(gross: '10.00');
        $break = $this->price(gross: '9.00', quantity: 10);
        $sale = $this->price(gross: '8.00', type: 'sale');
        $prices = new Prices($regular, $break, $sale)->withAddedRule(new Rule\Quantity());

        $this->assertSame([$regular, $sale], $prices->filterAvailable(quantity: 1)->all());
        $this->assertSame([$regular, $break, $sale], $prices->filterAvailable(quantity: null)->all());
        $this->assertSame([$regular, $break], $prices->filterAvailable(quantity: null, type: 'regular')->all());
    }

    public function testFilterAvailableMethodKeepsFallbackAndRules()
    {
        $fallback = $this->price(gross: '1.00');
        $prices = new Prices()->withAddedRule(new Rule\Active())->withFallback($fallback)->filterAvailable();

        $this->assertSame($fallback, $prices->fallback());
        $this->assertTrue($prices->rules()->has('active'));
    }

    public function testFilterTypeMethod()
    {
        $regular = $this->price(gross: '10.00');
        $sale = $this->price(gross: '8.00', type: 'sale');
        $break = $this->price(gross: '9.00', type: 'break');
        $prices = new Prices($regular, $sale, $break);

        $newPrices = $prices->filterType('regular', 'break');

        $this->assertNotSame($prices, $newPrices);
        $this->assertSame([$regular, $break], $newPrices->all());
        // types are compared exactly:
        $this->assertSame([], $prices->filterType('Regular')->all());
    }

    public function testFilterMethod()
    {
        $regular = $this->price(gross: '10.00');
        $break = $this->price(gross: '9.00', quantity: 10);
        $prices = new Prices($regular, $break);

        $newPrices = $prices->filter(fn (PriceInterface $price): bool => $price->quantity() > 1);

        $this->assertNotSame($prices, $newPrices);
        $this->assertSame([$break], $newPrices->all());
        $this->assertSame([0], array_keys($newPrices->all()));
    }

    public function testMapMethod()
    {
        $prices = new Prices($this->price(gross: '10.00'), $this->price(gross: '9.00'));

        $newPrices = $prices->map(fn (PriceInterface $price): PriceInterface => $price->withCountryKey('CH'));

        $this->assertNotSame($prices, $newPrices);
        $this->assertNull($prices->first()->countryKey());
        $this->assertSame(['CH', 'CH'], array_map(fn (PriceInterface $price): ?string => $price->countryKey(), $newPrices->all()));
    }

    public function testSortMethod()
    {
        $a = $this->price(gross: '10.00', priority: 2);
        $b = $this->price(gross: '9.00', priority: 1);
        $prices = new Prices($a, $b);

        $newPrices = $prices->sort(fn (PriceInterface $x, PriceInterface $y): int => $x->priority() <=> $y->priority());

        $this->assertNotSame($prices, $newPrices);
        $this->assertSame([$a, $b], $prices->all());
        $this->assertSame([$b, $a], $newPrices->all());
    }

    public function testSortByPriceMethod()
    {
        $expensive = $this->price(gross: '12.00');
        $sale = $this->price(gross: '15.00', discountGross: '8.00');
        $regular = $this->price(gross: '10.00');
        $prices = new Prices($expensive, $sale, $regular);

        $this->assertSame([$sale, $regular, $expensive], $prices->sortByPrice()->all());
        $this->assertSame([$expensive, $regular, $sale], $prices->sortByPrice(ascending: false)->all());
    }

    public function testSortByPriceMethodComparesNumbers()
    {
        $nine = $this->price(gross: '9.00');
        $ten = $this->price(gross: '10.00');

        // not as strings, '10.00' < '9.00':
        $this->assertSame([$nine, $ten], new Prices($ten, $nine)->sortByPrice()->all());
    }

    public function testSortByQuantityMethod()
    {
        $one = $this->price(gross: '10.00');
        $hundred = $this->price(gross: '8.00', quantity: 100);
        $ten = $this->price(gross: '9.00', quantity: 10);
        $prices = new Prices($hundred, $one, $ten);

        $this->assertSame([$one, $ten, $hundred], $prices->sortByQuantity()->all());
        $this->assertSame([$hundred, $ten, $one], $prices->sortByQuantity(ascending: false)->all());
    }

    public function testFirstMethod()
    {
        $regular = $this->price(gross: '10.00');

        $this->assertSame($regular, new Prices($regular, $this->price(gross: '9.00'))->first());
        $this->assertNull(new Prices()->first());
    }

    public function testLastMethod()
    {
        $break = $this->price(gross: '9.00');

        $this->assertSame($break, new Prices($this->price(gross: '10.00'), $break)->last());
        $this->assertNull(new Prices()->last());
    }

    public function testAllMethod()
    {
        $regular = $this->price(gross: '10.00');

        $this->assertSame([$regular], new Prices($regular)->all());
        $this->assertSame([], new Prices()->all());
    }

    public function testToArrayMethod()
    {
        $regular = $this->price(gross: '10.00');
        $break = $this->price(gross: '9.00', quantity: 10);

        $this->assertSame([$regular->toArray(), $break->toArray()], new Prices($regular, $break)->toArray());
        $this->assertSame([], new Prices()->toArray());
    }

    public function testJsonSerializeMethod()
    {
        $prices = new Prices($this->price(gross: '10.00'));

        $this->assertSame($prices->toArray(), $prices->jsonSerialize());
        $this->assertSame(json_encode($prices->toArray()), json_encode($prices));
    }

    public function testCountMethod()
    {
        $this->assertSame(2, new Prices($this->price(gross: '10.00'), $this->price(gross: '9.00'))->count());
        $this->assertSame(0, count(new Prices()));
    }

    public function testGetIteratorMethod()
    {
        $regular = $this->price(gross: '10.00');
        $break = $this->price(gross: '9.00');
        $iterated = [];

        foreach (new Prices($regular, $break) as $key => $price) {
            $iterated[$key] = $price;
        }

        $this->assertSame([0 => $regular, 1 => $break], $iterated);
    }

    private function price(mixed ...$parameters): PriceInterface
    {
        return new PriceFactory(defaultCurrencyKey: 'CHF')->createPrice(...$parameters);
    }

    private function calculator(): PriceCalculator
    {
        return new PriceCalculator(currencyConverter: new CurrencyConverter(rates: new ExchangeRates(base: 'CHF', rates: ['EUR' => '0.95'])));
    }
}