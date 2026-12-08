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

use Tobento\Service\Money\Exception\CurrencyCreateException;
use Tobento\Service\Money\Number\NumberInterface;

/**
 * CurrencyFactoryInterface
 */
interface CurrencyFactoryInterface
{
    /**
     * Create a new Currency.
     *
     * @param string $key The key such as 'CHF'.
     * @param string $name
     * @param int $decimals
     * @param null|NumberInterface|string $roundingNet The rounding step for net amounts, null or zero for none.
     * @param null|NumberInterface|string $roundingGross The rounding step for gross amounts, null or zero for none.
     * @param string $symbol
     * @param SymbolPlacement $symbolPlacement
     * @param string $symbolSeparator The text between the symbol and the number.
     * @param string $thousandSeparator
     * @param string $decimalSeparator
     * @return CurrencyInterface
     * @throws CurrencyCreateException
     */
    public function createCurrency(
        string $key,
        string $name = '',
        int $decimals = 2,
        null|NumberInterface|string $roundingNet = null,
        null|NumberInterface|string $roundingGross = null,
        string $symbol = '',
        SymbolPlacement $symbolPlacement = SymbolPlacement::Before,
        string $symbolSeparator = ' ',
        string $thousandSeparator = "'",
        string $decimalSeparator = '.',
    ): CurrencyInterface;

    /**
     * Create a new Currency from an array such as stored currencies:
     *
     * [
     *     'key' => 'CHF',
     *     'name' => 'Schweizer Franken',
     *     'decimals' => 2,
     *     'rounding_net' => '0', // zero for none
     *     'rounding_gross' => '0.05',
     *     'symbol' => 'CHF',
     *     'symbol_placement' => 0, // 0 = before, 1 = after
     *     'thousand_separator' => "'",
     *     'decimal_separator' => '.',
     * ]
     *
     * @param array<string, mixed> $currency
     * @return CurrencyInterface
     * @throws CurrencyCreateException
     */
    public function createCurrencyFromArray(array $currency): CurrencyInterface;
}