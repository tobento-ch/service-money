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

/**
 * The location taxes are resolved for, e.g. the delivery address of the customer.
 */
class TaxLocation
{
    /**
     * Create a new TaxLocation.
     *
     * @param null|string $countryKey The country code such as 'CH'.
     * @param null|string $stateKey The state such as 'ZH' or 'CA'.
     * @param null|string $postcode Such as '8001'.
     */
    public function __construct(
        protected null|string $countryKey = null,
        protected null|string $stateKey = null,
        protected null|string $postcode = null,
    ) {}

    /**
     * Returns the country key or null if unknown.
     *
     * @return null|string
     */
    public function countryKey(): null|string
    {
        return $this->countryKey;
    }

    /**
     * Returns the state key or null if unknown.
     *
     * @return null|string
     */
    public function stateKey(): null|string
    {
        return $this->stateKey;
    }

    /**
     * Returns the postcode or null if unknown.
     *
     * @return null|string
     */
    public function postcode(): null|string
    {
        return $this->postcode;
    }
}