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
use Tobento\Service\Money\Price\Rule\Country;
use Tobento\Service\Money\Price\Rule\RuleInterface;

class CountryTest extends TestCase
{
    public function testThatImplementsInterfaces()
    {
        $this->assertInstanceOf(RuleInterface::class, new Country(countryKey: 'CH'));
    }

    public function testKeyMethod()
    {
        $this->assertSame('country', new Country(countryKey: 'CH')->key());
    }

    public function testMatchMethodMatchesPricesForAllCountries()
    {
        $this->assertSame(0, new Country(countryKey: 'CH')->match(price: $this->price(), quantity: null, attributes: []));
        $this->assertSame(0, new Country(countryKey: null)->match(price: $this->price(), quantity: null, attributes: []));
    }

    public function testMatchMethodBoostsPricesOfTheCountry()
    {
        $rule = new Country(countryKey: 'CH');

        $this->assertSame(10, $rule->match(price: $this->price(countryKey: 'CH'), quantity: null, attributes: []));
        $this->assertNull($rule->match(price: $this->price(countryKey: 'DE'), quantity: null, attributes: []));
    }

    public function testMatchMethodIsNotCaseSensitive()
    {
        // countries of addresses, as for tax rates:
        $this->assertSame(10, new Country(countryKey: 'ch')->match(price: $this->price(countryKey: 'CH'), quantity: null, attributes: []));
        $this->assertSame(10, new Country(countryKey: 'CH')->match(price: $this->price(countryKey: 'ch'), quantity: null, attributes: []));
        $this->assertSame(10, new Country(countryKey: ' CH ')->match(price: $this->price(countryKey: 'Ch'), quantity: null, attributes: []));
        $this->assertNull(new Country(countryKey: 'de')->match(price: $this->price(countryKey: 'CH'), quantity: null, attributes: []));
    }

    public function testMatchMethodWithPriority()
    {
        $rule = new Country(countryKey: 'CH', priority: 50);

        $this->assertSame(50, $rule->match(price: $this->price(countryKey: 'CH'), quantity: null, attributes: []));
    }

    public function testMatchMethodWithoutCountryDoesNotMatchPricesOfCountries()
    {
        // the country is unknown, e.g. no address yet:
        $this->assertNull(new Country(countryKey: null)->match(price: $this->price(countryKey: 'CH'), quantity: null, attributes: []));
    }

    private function price(mixed ...$parameters): PriceInterface
    {
        return new PriceFactory(defaultCurrencyKey: 'CHF')->createPrice(...['gross' => '10.00', ...$parameters]);
    }
}