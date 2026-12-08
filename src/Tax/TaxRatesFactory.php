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
 * TaxRatesFactory
 */
class TaxRatesFactory implements TaxRatesFactoryInterface
{
    /**
     * Create a new TaxRatesFactory.
     *
     * @param TaxRateFactoryInterface $taxRateFactory
     */
    public function __construct(
        protected TaxRateFactoryInterface $taxRateFactory = new TaxRateFactory(),
    ) {}

    /**
     * Create a new TaxRates.
     *
     * @param TaxRateInterface ...$rates
     * @return TaxRatesInterface
     */
    public function createTaxRates(TaxRateInterface ...$rates): TaxRatesInterface
    {
        return new TaxRates(...$rates);
    }

    /**
     * Create a new TaxRates from an array of tax rate arrays. An entry that is not an array throws, with the key and the entry as data.
     *
     * @param array<array-key, mixed> $rates
     * @return TaxRatesInterface
     * @throws TaxRateCreateException
     */
    public function createTaxRatesFromArray(array $rates): TaxRatesInterface
    {
        $created = [];

        foreach ($rates as $key => $rate) {
            // not silently skipped, the prices of a missing rate would have no tax:
            if (!is_array($rate)) {
                throw new TaxRateCreateException(
                    data: [$key => $rate],
                    message: sprintf('Invalid tax rate at [%s], an array expected', $key),
                );
            }

            $created[] = $this->taxRateFactory->createTaxRateFromArray($rate);
        }

        return new TaxRates(...$created);
    }
}