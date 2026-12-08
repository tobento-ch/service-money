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

namespace Tobento\Service\Money\Tax;

use Tobento\Service\Money\Exception\TaxRateCreateException;

/**
 * TaxRatesFactoryInterface
 */
interface TaxRatesFactoryInterface
{
    /**
     * Create a new TaxRates.
     *
     * @param TaxRateInterface ...$rates
     * @return TaxRatesInterface
     */
    public function createTaxRates(TaxRateInterface ...$rates): TaxRatesInterface;

    /**
     * Create a new TaxRates from an array of tax rate arrays. An entry that is not an array throws, with the key and the entry as data.
     *
     * @param array<array-key, mixed> $rates
     * @return TaxRatesInterface
     * @throws TaxRateCreateException
     */
    public function createTaxRatesFromArray(array $rates): TaxRatesInterface;
}