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
 * Matches prices in the current currency (with a priority boost) and prices in the default currency,
 * which are meant to be converted to the current currency. Prices in other currencies do not match.
 */
class Currency implements RuleInterface
{
    /**
     * Create a new Currency.
     *
     * @param string $currencyKey The current currency such as 'EUR'.
     * @param string $defaultCurrencyKey The default currency such as 'CHF'.
     * @param int $priority The priority boost for prices in the current currency.
     */
    public function __construct(
        protected string $currencyKey,
        protected string $defaultCurrencyKey,
        protected int $priority = 10,
    ) {}

    /**
     * Returns the key of the rule.
     *
     * @return string
     */
    public function key(): string
    {
        return 'currency';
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
        if ($price->currencyKey() === $this->currencyKey) {
            return $this->priority;
        }

        return $price->currencyKey() === $this->defaultCurrencyKey ? 0 : null;
    }
}