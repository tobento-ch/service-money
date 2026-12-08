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

namespace Tobento\Service\Money\Currency;

/**
 * CurrentCurrency
 */
class CurrentCurrency implements CurrentCurrencyInterface
{
    /**
     * Create a new CurrentCurrency.
     *
     * @param CurrencyInterface $currency
     */
    public function __construct(
        protected CurrencyInterface $currency,
    ) {}

    /**
     * Returns the current currency.
     *
     * @return CurrencyInterface
     */
    public function currency(): CurrencyInterface
    {
        return $this->currency;
    }

    /**
     * Returns the key of the current currency such as 'CHF'.
     *
     * @return string
     */
    public function key(): string
    {
        return $this->currency()->key();
    }
}