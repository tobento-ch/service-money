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
 * For objects holding line prices, e.g. an amount from the order lines.
 */
interface HasLinePricesInterface
{
    /**
     * Returns the line prices.
     *
     * @return LinePricesInterface
     */
    public function linePrices(): LinePricesInterface;
}