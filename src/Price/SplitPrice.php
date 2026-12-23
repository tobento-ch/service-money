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

use Tobento\Service\Money\Exception\InvalidArgumentException;

/**
 * A price with its line prices, e.g. a fee split over the lines being paid, each with the tax of its line.
 */
class SplitPrice implements SplitPriceInterface
{
    /**
     * Create a new SplitPrice.
     *
     * @param PriceInterface $price The price, the sum of the line prices, e.g. calculated by PriceCalculator::sum().
     * @param LinePricesInterface $linePrices The line prices, e.g. by PriceCalculator::split(). The price itself if not split.
     * @throws InvalidArgumentException If no line prices are given or one is in another currency than the price.
     */
    public function __construct(
        protected PriceInterface $price,
        protected LinePricesInterface $linePrices,
    ) {
        if (count($linePrices) === 0) {
            throw new InvalidArgumentException('A split price needs at least one line price');
        }

        foreach ($linePrices as $linePrice) {
            if ($linePrice->currencyKey() !== $price->currencyKey()) {
                throw new InvalidArgumentException(sprintf(
                    'The line prices of a split price must be in its currency [%s], got [%s]',
                    $price->currencyKey(),
                    $linePrice->currencyKey(),
                ));
            }
        }
    }

    /**
     * Returns the price, the sum of the line prices, e.g. to display.
     *
     * @return PriceInterface
     */
    public function price(): PriceInterface
    {
        return $this->price;
    }

    /**
     * Returns the line prices, e.g. one per line with its tax, for the tax breakdown.
     *
     * @return LinePricesInterface
     */
    public function linePrices(): LinePricesInterface
    {
        return $this->linePrices;
    }

    /**
     * Returns the price and its line prices as arrays, e.g. for json.
     *
     * @return array{price: array<string, mixed>, line_prices: array<array-key, array<string, mixed>>}
     */
    public function toArray(): array
    {
        return [
            'price' => $this->price()->toArray(),
            'line_prices' => $this->linePrices()->toArray(),
        ];
    }

    /**
     * Returns the price and its line prices as arrays for json.
     *
     * @return array{price: array<string, mixed>, line_prices: array<array-key, array<string, mixed>>}
     */
    public function jsonSerialize(): array
    {
        return $this->toArray();
    }
}