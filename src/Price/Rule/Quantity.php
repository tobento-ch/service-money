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

namespace Tobento\Service\Money\Price\Rule;

use Tobento\Service\Money\Price\PriceInterface;

/**
 * Matches prices whose minimum quantity is reached. A null quantity matches all prices.
 */
class Quantity implements RuleInterface
{
    /**
     * Returns the key of the rule.
     *
     * @return string
     */
    public function key(): string
    {
        return 'quantity';
    }

    /**
     * Returns null if the price does not match, otherwise the priority boost (0 for none).
     *
     * @param PriceInterface $price
     * @param null|int $quantity
     * @param array<array-key, mixed> $attributes
     * @return null|int
     */
    public function match(PriceInterface $price, null|int $quantity, array $attributes): null|int
    {
        if ($quantity !== null && $quantity < $price->quantity()) {
            return null;
        }

        return 0;
    }
}