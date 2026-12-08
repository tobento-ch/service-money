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

namespace Tobento\Service\Money\Tax\Breakdown;

use RoundingMode;
use Tobento\Service\Money\Currency\CurrencyInterface;
use Tobento\Service\Money\Exception\InvalidArgumentException;
use Tobento\Service\Money\Price\PriceInterface;

/**
 * Creates the tax breakdown (net, gross and tax per tax) of prices such as for an invoice.
 * Shops and accounting systems sum and round differently, the results can differ by a cent.
 */
interface TaxBreakdownStrategyInterface
{
    /**
     * Returns the tax breakdown of the prices (the effective amounts, i.e. with discount).
     *
     * @param array<array-key, PriceInterface> $prices The line prices, not totals.
     * @param null|CurrencyInterface $currency If set, the amounts are rounded to the currency decimals, otherwise unrounded.
     * @param RoundingMode $mode
     * @return TaxBreakdownInterface
     * @throws InvalidArgumentException If no prices are given.
     */
    public function breakdown(
        array $prices,
        null|CurrencyInterface $currency = null,
        RoundingMode $mode = RoundingMode::HalfAwayFromZero,
    ): TaxBreakdownInterface;
}