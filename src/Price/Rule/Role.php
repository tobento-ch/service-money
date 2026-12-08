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
 * Matches prices for all roles and prices for the current role, which get a priority boost.
 */
class Role implements RuleInterface
{
    /**
     * Create a new Role.
     *
     * @param null|string $roleKey The role of the current context, null if unknown.
     * @param int $priority The priority boost for prices specific to the role.
     */
    public function __construct(
        protected null|string $roleKey,
        protected int $priority = 10,
    ) {}

    /**
     * Returns the key of the rule.
     *
     * @return string
     */
    public function key(): string
    {
        return 'role';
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
        $priceKey = $price->roleKey();

        if ($priceKey === null) {
            return 0;
        }

        return $priceKey === $this->roleKey ? $this->priority : null;
    }
}