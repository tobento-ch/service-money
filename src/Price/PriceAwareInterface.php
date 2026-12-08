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
 * For objects creating a price representing them, e.g. a shipping method calculating its price from its settings.
 */
interface PriceAwareInterface
{
    /**
     * Returns a price representing the object.
     *
     * @return PriceInterface
     */
    public function toPrice(): PriceInterface;
}