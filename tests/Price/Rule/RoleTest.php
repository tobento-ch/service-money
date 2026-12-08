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
use Tobento\Service\Money\Price\Rule\Role;
use Tobento\Service\Money\Price\Rule\RuleInterface;

class RoleTest extends TestCase
{
    public function testThatImplementsInterfaces()
    {
        $this->assertInstanceOf(RuleInterface::class, new Role(roleKey: 'business'));
    }

    public function testKeyMethod()
    {
        $this->assertSame('role', new Role(roleKey: 'business')->key());
    }

    public function testMatchMethodMatchesPricesForAllRoles()
    {
        $this->assertSame(0, new Role(roleKey: 'business')->match(price: $this->price(), quantity: null, attributes: []));
        $this->assertSame(0, new Role(roleKey: null)->match(price: $this->price(), quantity: null, attributes: []));
    }

    public function testMatchMethodBoostsPricesOfTheRole()
    {
        $rule = new Role(roleKey: 'business');

        $this->assertSame(10, $rule->match(price: $this->price(roleKey: 'business'), quantity: null, attributes: []));
        $this->assertNull($rule->match(price: $this->price(roleKey: 'guest'), quantity: null, attributes: []));

        // case-sensitive, 'Business' is another role:
        $this->assertNull($rule->match(price: $this->price(roleKey: 'Business'), quantity: null, attributes: []));
    }

    public function testMatchMethodWithPriority()
    {
        $rule = new Role(roleKey: 'business', priority: 50);

        $this->assertSame(50, $rule->match(price: $this->price(roleKey: 'business'), quantity: null, attributes: []));
    }

    public function testMatchMethodWithoutRoleDoesNotMatchPricesOfRoles()
    {
        $this->assertNull(new Role(roleKey: null)->match(price: $this->price(roleKey: 'business'), quantity: null, attributes: []));
    }

    private function price(mixed ...$parameters): PriceInterface
    {
        return new PriceFactory(defaultCurrencyKey: 'CHF')->createPrice(...['gross' => '10.00', ...$parameters]);
    }
}