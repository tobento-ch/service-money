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
 * For objects holding a price, e.g. a cart line or an order item.
 */
interface HasPriceInterface
{
    /**
     * Returns the price.
     *
     * @return PriceInterface
     */
    public function price(): PriceInterface;
}