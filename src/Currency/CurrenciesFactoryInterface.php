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

use Tobento\Service\Money\Exception\CurrencyCreateException;

/**
 * CurrenciesFactoryInterface
 */
interface CurrenciesFactoryInterface
{
    /**
     * Create a new Currencies.
     *
     * @param CurrencyInterface ...$currencies
     * @return CurrenciesInterface
     */
    public function createCurrencies(CurrencyInterface ...$currencies): CurrenciesInterface;

    /**
     * Create a new Currencies from an array of currency arrays.
     *
     * @param array<array-key, array<string, mixed>> $currencies
     * @return CurrenciesInterface
     * @throws CurrencyCreateException
     */
    public function createCurrenciesFromArray(array $currencies): CurrenciesInterface;
}