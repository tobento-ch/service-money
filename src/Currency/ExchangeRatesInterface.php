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

use Tobento\Service\Money\Exception\ExchangeRateNotFoundException;

/**
 * ExchangeRatesInterface
 */
interface ExchangeRatesInterface
{
    /**
     * Returns true if a rate from the currency to the currency exists, otherwise false.
     *
     * @param string $from The currency key such as 'CHF'.
     * @param string $to The currency key such as 'EUR'.
     * @return bool
     */
    public function has(string $from, string $to): bool;

    /**
     * Returns the exchange rate from the currency to the currency.
     *
     * @param string $from The currency key such as 'CHF'.
     * @param string $to The currency key such as 'EUR'.
     * @return ExchangeRateInterface
     * @throws ExchangeRateNotFoundException
     */
    public function rate(string $from, string $to): ExchangeRateInterface;
}