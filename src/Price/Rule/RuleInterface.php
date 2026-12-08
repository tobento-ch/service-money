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
 * A rule deciding if a price is available and how much its priority is increased.
 * Rules never change the price.
 */
interface RuleInterface
{
    /**
     * Returns the key of the rule. Rules with the same key replace each other.
     *
     * @return string
     */
    public function key(): string;

    /**
     * Returns null if the price does not match, otherwise the priority boost (0 for none).
     *
     * @param PriceInterface $price
     * @param null|int $quantity The quantity or null for any quantity, e.g. to list price breaks.
     * @param array<array-key, mixed> $attributes Context values such as ['weight' => '2.5'].
     * @return null|int
     */
    public function match(PriceInterface $price, null|int $quantity, array $attributes): null|int;
}