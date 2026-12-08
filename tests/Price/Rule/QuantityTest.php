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
use Tobento\Service\Money\Price\Rule\Quantity;
use Tobento\Service\Money\Price\Rule\RuleInterface;

class QuantityTest extends TestCase
{
    public function testThatImplementsInterfaces()
    {
        $this->assertInstanceOf(RuleInterface::class, new Quantity());
    }

    public function testKeyMethod()
    {
        $this->assertSame('quantity', new Quantity()->key());
    }

    public function testMatchMethodMatchesIfMinimumQuantityIsReached()
    {
        $rule = new Quantity();
        $price = $this->price(quantity: 10);

        $this->assertNull($rule->match(price: $price, quantity: 9, attributes: []));
        $this->assertSame(0, $rule->match(price: $price, quantity: 10, attributes: []));
        $this->assertSame(0, $rule->match(price: $price, quantity: 11, attributes: []));
    }

    public function testMatchMethodWithNullQuantityMatchesAllPrices()
    {
        // e.g. to list the price breaks:
        $this->assertSame(0, new Quantity()->match(price: $this->price(quantity: 10), quantity: null, attributes: []));
    }

    public function testMatchMethodWithZeroQuantity()
    {
        $this->assertNull(new Quantity()->match(price: $this->price(quantity: 1), quantity: 0, attributes: []));
    }

    private function price(mixed ...$parameters): PriceInterface
    {
        return new PriceFactory(defaultCurrencyKey: 'CHF')->createPrice(...['gross' => '10.00', ...$parameters]);
    }
}