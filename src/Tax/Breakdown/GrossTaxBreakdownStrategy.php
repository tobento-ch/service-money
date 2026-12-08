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
 * Sums the gross amounts per tax and rounds them, the tax is calculated from the gross:
 * gross * rate / (100 + rate), rounded; net = gross - tax. Typical for B2C in CH/EU (prices incl. VAT).
 */
class GrossTaxBreakdownStrategy extends AbstractTaxBreakdownStrategy
{
    /**
     * Returns the net and gross calculated from the summed gross amount.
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
        $gross = $this->round($gross, $currency, $mode);
        $taxAmount = $this->round($this->taxFromGross($gross, $tax), $currency, $mode);

        return [$gross->minus($taxAmount), $gross];
    }
}