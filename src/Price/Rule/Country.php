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
 * Matches prices for all countries and prices for the current country, which get a priority boost.
 * The countries are compared without case and surrounding spaces, as of addresses, e.g. 'ch' matches 'CH'.
 */
class Country implements RuleInterface
{
    /**
     * Create a new Country.
     *
     * @param null|string $countryKey The country of the current context, null if unknown.
     * @param int $priority The priority boost for prices specific to the country.
     */
    public function __construct(
        protected null|string $countryKey,
        protected int $priority = 10,
    ) {}

    /**
     * Returns the key of the rule.
     *
     * @return string
     */
    public function key(): string
    {
        return 'country';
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
        $priceKey = $price->countryKey();

        if ($priceKey === null) {
            return 0;
        }

        // countries of addresses, so not case-sensitive, as for tax rates:
        return $this->countryKey !== null && strtoupper(trim($priceKey)) === strtoupper(trim($this->countryKey))
            ? $this->priority
            : null;
    }
}