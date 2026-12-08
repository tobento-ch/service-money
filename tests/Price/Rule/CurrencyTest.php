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

use PHPUnit\Framework\TestCase;
use Tobento\Service\Money\Price\PriceFactory;
use Tobento\Service\Money\Price\PriceInterface;
use Tobento\Service\Money\Price\Rule\Currency;
use Tobento\Service\Money\Price\Rule\RuleInterface;

class CurrencyTest extends TestCase
{
    public function testThatImplementsInterfaces()
    {
        $this->assertInstanceOf(RuleInterface::class, new Currency(currencyKey: 'EUR', defaultCurrencyKey: 'CHF'));
    }

    public function testKeyMethod()
    {
        $this->assertSame('currency', new Currency(currencyKey: 'EUR', defaultCurrencyKey: 'CHF')->key());
    }

    public function testMatchMethodBoostsPricesInTheCurrency()
    {
        $rule = new Currency(currencyKey: 'EUR', defaultCurrencyKey: 'CHF');

        $this->assertSame(10, $rule->match(price: $this->price(currencyKey: 'EUR'), quantity: null, attributes: []));
    }

    public function testMatchMethodMatchesPricesInTheDefaultCurrency()
    {
        // to be converted to the current currency:
        $rule = new Currency(currencyKey: 'EUR', defaultCurrencyKey: 'CHF');

        $this->assertSame(0, $rule->match(price: $this->price(currencyKey: 'CHF'), quantity: null, attributes: []));
    }

    public function testMatchMethodDoesNotMatchPricesInOtherCurrencies()
    {
        $rule = new Currency(currencyKey: 'EUR', defaultCurrencyKey: 'CHF');

        $this->assertNull($rule->match(price: $this->price(currencyKey: 'USD'), quantity: null, attributes: []));

        // case-sensitive, 'eur' is another currency:
        $this->assertNull($rule->match(price: $this->price(currencyKey: 'eur'), quantity: null, attributes: []));
    }

    public function testMatchMethodWithCurrencyBeingTheDefault()
    {
        $rule = new Currency(currencyKey: 'CHF', defaultCurrencyKey: 'CHF');

        $this->assertSame(10, $rule->match(price: $this->price(currencyKey: 'CHF'), quantity: null, attributes: []));
    }

    public function testMatchMethodWithPriority()
    {
        $rule = new Currency(currencyKey: 'EUR', defaultCurrencyKey: 'CHF', priority: 50);

        $this->assertSame(50, $rule->match(price: $this->price(currencyKey: 'EUR'), quantity: null, attributes: []));
    }

    private function price(mixed ...$parameters): PriceInterface
    {
        return new PriceFactory(defaultCurrencyKey: 'CHF')->createPrice(...['gross' => '10.00', ...$parameters]);
    }
}