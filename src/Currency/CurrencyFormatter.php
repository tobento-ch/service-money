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
 * Works with the decimal string only, no float, so the output is the same on every server.
 */
class CurrencyFormatter implements CurrencyFormatterInterface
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
    ): string {
        return $this->combine($this->formatNumber($amount, $currency, $mode), $currency->symbol(), $currency);
    }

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
    ): string {
        $value = $amount->round($currency->decimals(), $mode)->value();
        $negative = str_starts_with($value, '-');
        [$integer, $fraction] = array_pad(explode('.', ltrim($value, '-')), 2, '');

        // group the integer part by thousands from the right (multibyte separators such as ’ are fine):
        $first = strlen($integer) % 3 ?: 3;
        $groups = [substr($integer, 0, $first), ...str_split(substr($integer, $first) ?: '', 3)];
        $integer = implode($currency->thousandSeparator(), array_filter($groups, fn (string $group): bool => $group !== ''));

        $number = $fraction === '' ? $integer : $integer.$currency->decimalSeparator().$fraction;

        return $negative ? '-'.$number : $number;
    }

    /**
     * Returns the formatted number and symbol combined by the symbol placement and separator of the currency.
     *
     * @param string $number The formatted number.
     * @param string $symbol
     * @param CurrencyInterface $currency
     * @return string
     */
    public function combine(string $number, string $symbol, CurrencyInterface $currency): string
    {
        if ($symbol === '') {
            return $number;
        }

        return $currency->symbolPlacement() === SymbolPlacement::Before
            ? $symbol.$currency->symbolSeparator().$number
            : $number.$currency->symbolSeparator().$symbol;
    }
}