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

namespace Tobento\Service\Money\Price;

/**
 * For objects holding prices, e.g. a product or a variant.
 */
interface HasPricesInterface
{
    /**
     * Returns the prices.
     *
     * @return PricesInterface
     */
    public function prices(): PricesInterface;
}