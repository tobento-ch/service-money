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

use JsonSerializable;

/**
 * A price with its line prices, e.g. a fee split over the lines being paid, each with the tax of its line.
 */
interface SplitPriceInterface extends JsonSerializable
{
    /**
     * Returns the price, the sum of the line prices, e.g. to display.
     *
     * @return PriceInterface
     */
    public function price(): PriceInterface;

    /**
     * Returns the line prices, e.g. one per line with its tax, for the tax breakdown.
     *
     * @return LinePricesInterface
     */
    public function linePrices(): LinePricesInterface;

    /**
     * Returns the price and its line prices as arrays, e.g. for json.
     *
     * @return array{price: array<string, mixed>, line_prices: array<array-key, array<string, mixed>>}
     */
    public function toArray(): array;
}