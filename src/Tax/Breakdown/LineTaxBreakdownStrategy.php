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
use Tobento\Service\Money\Number\NumberInterface;
use Tobento\Service\Money\Tax\TaxInterface;

/**
 * Sums the line net and gross amounts per tax, the tax is gross minus net.
 * Use it if the lines are already rounded (e.g. with PriceCalculator::round()). The default.
 */
class LineTaxBreakdownStrategy extends AbstractTaxBreakdownStrategy
{
    /**
     * Returns the summed net and gross, each rounded if a currency is given.
     *
     * @param TaxInterface $tax
     * @param NumberInterface $net
     * @param NumberInterface $gross
     * @param null|CurrencyInterface $currency
     * @param RoundingMode $mode
     * @return array{0: NumberInterface, 1: NumberInterface} The net and gross.
     */
    protected function amounts(
        TaxInterface $tax,
        NumberInterface $net,
        NumberInterface $gross,
        null|CurrencyInterface $currency,
        RoundingMode $mode,
    ): array {
        return [$this->round($net, $currency, $mode), $this->round($gross, $currency, $mode)];
    }
}