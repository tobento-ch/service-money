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

use Closure;
use Tobento\Service\Money\Price\PriceInterface;

/**
 * A rule using a callback, e.g. for shipping prices by weight:
 *
 * new Callback('weight', function(PriceInterface $price, null|int $quantity, array $attributes): null|int {
 *     ...
 * });
 */
class Callback implements RuleInterface
{
    /**
     * Create a new Callback.
     *
     * @param string $key
     * @param Closure(PriceInterface, null|int, array<array-key, mixed>): (null|int) $callback
     */
    public function __construct(
        protected string $key,
        protected Closure $callback,
    ) {}

    /**
     * Returns the key of the rule.
     *
     * @return string
     */
    public function key(): string
    {
        return $this->key;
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
        return ($this->callback)($price, $quantity, $attributes);
    }
}