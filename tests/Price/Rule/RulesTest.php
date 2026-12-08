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

namespace Tobento\Service\Money\Test\Price\Rule;

use Countable;
use IteratorAggregate;
use PHPUnit\Framework\TestCase;
use Tobento\Service\Money\Price\PriceFactory;
use Tobento\Service\Money\Price\PriceInterface;
use Tobento\Service\Money\Price\Rule\Active;
use Tobento\Service\Money\Price\Rule\Callback;
use Tobento\Service\Money\Price\Rule\Country;
use Tobento\Service\Money\Price\Rule\Quantity;
use Tobento\Service\Money\Price\Rule\Role;
use Tobento\Service\Money\Price\Rule\Rules;
use Tobento\Service\Money\Price\Rule\RulesInterface;

class RulesTest extends TestCase
{
    public function testThatImplementsInterfaces()
    {
        $rules = new Rules();

        $this->assertInstanceOf(RulesInterface::class, $rules);
        $this->assertInstanceOf(IteratorAggregate::class, $rules);
        $this->assertInstanceOf(Countable::class, $rules);
    }

    public function testConstructorWithoutRules()
    {
        $this->assertSame([], new Rules()->all());
    }

    public function testConstructorKeysRulesByKey()
    {
        $active = new Active();
        $quantity = new Quantity();

        $this->assertSame(['active' => $active, 'quantity' => $quantity], new Rules($active, $quantity)->all());
    }

    public function testConstructorReplacesRuleOfSameKey()
    {
        $country = new Country(countryKey: 'CH');
        $otherCountry = new Country(countryKey: 'DE');

        $this->assertSame(['country' => $otherCountry], new Rules($country, $otherCountry)->all());
    }

    public function testWithRulesMethodReplacesAllRules()
    {
        $active = new Active();
        $quantity = new Quantity();

        $rules = new Rules($active);
        $newRules = $rules->withRules($quantity);

        $this->assertNotSame($rules, $newRules);
        $this->assertSame(['active' => $active], $rules->all());
        $this->assertSame(['quantity' => $quantity], $newRules->all());
    }

    public function testWithAddedRuleMethod()
    {
        $active = new Active();
        $quantity = new Quantity();

        $rules = new Rules($active);
        $newRules = $rules->withAddedRule($quantity);

        $this->assertNotSame($rules, $newRules);
        $this->assertSame(['active' => $active], $rules->all());
        $this->assertSame(['active' => $active, 'quantity' => $quantity], $newRules->all());
    }

    public function testWithAddedRuleMethodReplacesRuleOfSameKeyAtItsPosition()
    {
        $country = new Country(countryKey: 'CH');
        $active = new Active();
        $otherCountry = new Country(countryKey: 'DE');

        $rules = new Rules($country, $active)->withAddedRule($otherCountry);

        $this->assertSame(['country' => $otherCountry, 'active' => $active], $rules->all());
    }

    public function testWithoutRuleMethod()
    {
        $active = new Active();
        $quantity = new Quantity();

        $rules = new Rules($active, $quantity);
        $newRules = $rules->withoutRule('active', 'unknown');

        $this->assertNotSame($rules, $newRules);
        $this->assertCount(2, $rules);
        $this->assertSame(['quantity' => $quantity], $newRules->all());
    }

    public function testHasMethod()
    {
        $rules = new Rules(new Active());

        $this->assertTrue($rules->has(key: 'active'));
        $this->assertFalse($rules->has(key: 'quantity'));
    }

    public function testGetMethod()
    {
        $active = new Active();

        $rules = new Rules($active);

        $this->assertSame($active, $rules->get(key: 'active'));
        $this->assertNull($rules->get(key: 'quantity'));
    }

    public function testMatchMethodSumsBoosts()
    {
        $rules = new Rules(new Active(), new Country(countryKey: 'CH'), new Role(roleKey: 'business', priority: 5));

        $price = $this->price(countryKey: 'CH', roleKey: 'business');

        $this->assertSame(15, $rules->match(price: $price, quantity: null, attributes: []));
    }

    public function testMatchMethodReturnsNullIfOneRuleDoesNotMatch()
    {
        $rules = new Rules(new Active(), new Country(countryKey: 'CH'));

        $this->assertNull($rules->match(price: $this->price(active: false), quantity: null, attributes: []));
        $this->assertNull($rules->match(price: $this->price(countryKey: 'DE'), quantity: null, attributes: []));
    }

    public function testMatchMethodStopsAtFirstRuleNotMatching()
    {
        $called = false;

        $rules = new Rules(
            new Active(),
            new Callback(key: 'test', callback: function () use (&$called): int {
                $called = true;
                return 0;
            }),
        );

        $rules->match(price: $this->price(active: false), quantity: null, attributes: []);

        $this->assertFalse($called);
    }

    public function testMatchMethodWithoutRulesMatchesAll()
    {
        $this->assertSame(0, new Rules()->match(price: $this->price(active: false), quantity: null, attributes: []));
    }

    public function testMatchMethodPassesQuantityAndAttributes()
    {
        $rules = new Rules(new Quantity(), new Callback(
            key: 'weight',
            callback: fn (PriceInterface $price, null|int $quantity, array $attributes): null|int => ($attributes['weight'] ?? null) === 2 ? 0 : null,
        ));

        $price = $this->price(quantity: 10);

        $this->assertSame(0, $rules->match(price: $price, quantity: 10, attributes: ['weight' => 2]));
        $this->assertNull($rules->match(price: $price, quantity: 9, attributes: ['weight' => 2]));
        $this->assertNull($rules->match(price: $price, quantity: 10, attributes: ['weight' => 3]));
    }

    public function testCountMethod()
    {
        $this->assertSame(0, new Rules()->count());
        $this->assertCount(2, new Rules(new Active(), new Quantity()));
    }

    public function testGetIteratorMethod()
    {
        $active = new Active();
        $quantity = new Quantity();

        $iterated = [];

        foreach (new Rules($active, $quantity) as $key => $rule) {
            $iterated[$key] = $rule;
        }

        $this->assertSame(['active' => $active, 'quantity' => $quantity], $iterated);
    }

    private function price(mixed ...$parameters): PriceInterface
    {
        return new PriceFactory(defaultCurrencyKey: 'CHF')->createPrice(...['gross' => '10.00', ...$parameters]);
    }
}