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
use Tobento\Service\Money\Price\Rule\Callback;
use Tobento\Service\Money\Price\Rule\RuleInterface;

class CallbackTest extends TestCase
{
    public function testThatImplementsInterfaces()
    {
        $this->assertInstanceOf(RuleInterface::class, new Callback(key: 'weight', callback: fn (): int => 0));
    }

    public function testKeyMethod()
    {
        $this->assertSame('weight', new Callback(key: 'weight', callback: fn (): int => 0)->key());
    }

    public function testMatchMethodReturnsResultOfCallback()
    {
        // e.g. shipping prices by weight, the meta holding the maximum weight:
        $rule = new Callback(
            key: 'weight',
            callback: function (PriceInterface $price, null|int $quantity, array $attributes): null|int {
                $maxWeight = $price->meta()['max_weight'] ?? null;
                $weight = $attributes['weight'] ?? null;

                if (!is_int($maxWeight) || !is_int($weight)) {
                    return 0;
                }

                return $weight <= $maxWeight ? 5 : null;
            },
        );

        $price = $this->price(meta: ['max_weight' => 2]);

        $this->assertSame(5, $rule->match(price: $price, quantity: null, attributes: ['weight' => 2]));
        $this->assertNull($rule->match(price: $price, quantity: null, attributes: ['weight' => 3]));
        $this->assertSame(0, $rule->match(price: $price, quantity: null, attributes: []));
    }

    public function testMatchMethodPassesAllArguments()
    {
        $passed = [];

        $rule = new Callback(
            key: 'test',
            callback: function (PriceInterface $price, null|int $quantity, array $attributes) use (&$passed): null|int {
                $passed = [$price, $quantity, $attributes];
                return 0;
            },
        );

        $price = $this->price();
        $rule->match(price: $price, quantity: 3, attributes: ['weight' => 2]);

        $this->assertSame([$price, 3, ['weight' => 2]], $passed);
    }

    private function price(mixed ...$parameters): PriceInterface
    {
        return new PriceFactory(defaultCurrencyKey: 'CHF')->createPrice(...['gross' => '10.00', ...$parameters]);
    }
}