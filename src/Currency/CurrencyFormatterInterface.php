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

namespace Tobento\Service\Money\Currency;

use RoundingMode;
use Tobento\Service\Money\Number\NumberInterface;

/**
 * Formats amounts as plain text using the currency settings, e.g. "CHF 1'234.50".
 */
interface CurrencyFormatterInterface
{
    /**
     * Returns the formatted amount with the currency symbol, e.g. "CHF 1'234.50" or "1.234,50 €".
     * The amount is rounded to the currency decimals.
     *
     * @param NumberInterface $amount
     * @param CurrencyInterface $currency
     * @param RoundingMode $mode
     * @return string
     */
    public function format(
        NumberInterface $amount,
        CurrencyInterface $currency,
        RoundingMode $mode = RoundingMode::HalfAwayFromZero,
    ): string;

    /**
     * Returns the formatted amount without the currency symbol, e.g. "1'234.50".
     * The amount is rounded to the currency decimals.
     *
     * @param NumberInterface $amount
     * @param CurrencyInterface $currency
     * @param RoundingMode $mode
     * @return string
     */
    public function formatNumber(
        NumberInterface $amount,
        CurrencyInterface $currency,
        RoundingMode $mode = RoundingMode::HalfAwayFromZero,
    ): string;

    /**
     * Returns the formatted number and symbol combined by the symbol placement.
     *
     * @param string $number The formatted number.
     * @param string $symbol
     * @param CurrencyInterface $currency
     * @return string
     */
    public function combine(string $number, string $symbol, CurrencyInterface $currency): string;
}