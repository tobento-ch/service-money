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

use Tobento\Service\Money\Exception\OverflowException;
use Tobento\Service\Money\Number\NumberInterface;
use JsonSerializable;

/**
 * CurrencyInterface
 */
interface CurrencyInterface extends JsonSerializable
{
    /**
     * Returns the key such as 'CHF'.
     *
     * @return string
     */
    public function key(): string;

    /**
     * Returns the name such as 'Schweizer Franken'.
     *
     * @return string
     */
    public function name(): string;

    /**
     * Returns the number of decimals such as 2.
     *
     * @return int
     */
    public function decimals(): int;

    /**
     * Returns the rounding step for net amounts such as 0.01 or null to round to the decimals only.
     *
     * @return null|NumberInterface
     */
    public function roundingNet(): null|NumberInterface;

    /**
     * Returns the rounding step for gross amounts such as 0.05 or null to round to the decimals only.
     *
     * @return null|NumberInterface
     */
    public function roundingGross(): null|NumberInterface;

    /**
     * Returns the symbol such as 'CHF', 'Fr.' or '€'.
     *
     * @return string
     */
    public function symbol(): string;

    /**
     * Returns the symbol placement.
     *
     * @return SymbolPlacement
     */
    public function symbolPlacement(): SymbolPlacement;

    /**
     * Returns the text between the symbol and the number, e.g. ' ' for "CHF 1'234.50", '' for "$1,234.50".
     *
     * @return string
     */
    public function symbolSeparator(): string;

    /**
     * Returns the thousand separator such as "'".
     *
     * @return string
     */
    public function thousandSeparator(): string;

    /**
     * Returns the decimal separator such as '.'.
     *
     * @return string
     */
    public function decimalSeparator(): string;

    /**
     * Returns the number in minor units such as cents using the currency decimals.
     *
     * @param NumberInterface $number
     * @return int
     * @throws OverflowException If the result does not fit into an integer.
     */
    public function toMinorUnits(NumberInterface $number): int;

    /**
     * Returns the number from minor units such as cents using the currency decimals.
     *
     * @param int $amount
     * @return NumberInterface
     */
    public function fromMinorUnits(int $amount): NumberInterface;

    /**
     * Returns the object as array.
     *
     * @return array<string, mixed>
     */
    public function toArray(): array;
}