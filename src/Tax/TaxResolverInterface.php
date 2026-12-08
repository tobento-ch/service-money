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
 * Resolves the taxes for a location, one tax per tax class.
 * If tax classes are set, rates of inactive or unknown classes are not used.
 */
interface TaxResolverInterface
{
    /**
     * Returns the taxes for the location, indexed by tax class id, to be used by the PriceFactory.
     * Tax classes without a matching rate are missing, so prices with them get a NullTax.
     *
     * @param TaxLocation $location
     * @return TaxesInterface
     */
    public function resolve(TaxLocation $location): TaxesInterface;
}