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
use Tobento\Service\Money\Number\Number;
use Tobento\Service\Money\Number\NumberInterface;
use Tobento\Service\Money\Tax\TaxInterface;

/**
 * Sums the net amounts per tax and rounds them, the tax is calculated from the net:
 * net * rate / 100, rounded; gross = net + tax. Typical for B2B (net prices).
 */
class NetTaxBreakdownStrategy extends AbstractTaxBreakdownStrategy
{
    /**
     * Returns the net and gross calculated from the summed net amount.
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
        $net = $this->round($net, $currency, $mode);

        if ($tax->hasTaxes()) {
            // each tax rounded on its own, as it is calculated per tax for B2B:
            $taxAmount = new Number('0');

            foreach ($tax->taxes() as $single) {
                $base = $tax->taxableAmount($single, $net, $taxAmount);
                $taxAmount = $taxAmount->plus($this->round($this->taxFromNet($base, $single), $currency, $mode));
            }

            return [$net, $net->plus($taxAmount)];
        }

        $taxAmount = $this->round($this->taxFromNet($net, $tax), $currency, $mode);

        return [$net, $net->plus($taxAmount)];
    }
}