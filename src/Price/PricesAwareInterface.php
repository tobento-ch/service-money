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
 * For objects creating prices representing them, e.g. an entity with raw stored price data.
 */
interface PricesAwareInterface
{
    /**
     * Returns prices representing the object.
     *
     * @return PricesInterface
     */
    public function toPrices(): PricesInterface;
}