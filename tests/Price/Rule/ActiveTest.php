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
use Tobento\Service\Money\Price\Rule\Active;
use Tobento\Service\Money\Price\Rule\RuleInterface;

class ActiveTest extends TestCase
{
    public function testThatImplementsInterfaces()
    {
        $this->assertInstanceOf(RuleInterface::class, new Active());
    }

    public function testKeyMethod()
    {
        $this->assertSame('active', new Active()->key());
    }

    public function testMatchMethod()
    {
        $rule = new Active();

        $this->assertSame(0, $rule->match(price: $this->price(active: true), quantity: null, attributes: []));
        $this->assertNull($rule->match(price: $this->price(active: false), quantity: null, attributes: []));
    }

    private function price(mixed ...$parameters): PriceInterface
    {
        return new PriceFactory(defaultCurrencyKey: 'CHF')->createPrice(...['gross' => '10.00', ...$parameters]);
    }
}