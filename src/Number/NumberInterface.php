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

namespace Tobento\Service\Money\Number;

use JsonSerializable;
use RoundingMode;
use Stringable;
use Tobento\Service\Money\Exception\InvalidArgumentException;
use Tobento\Service\Money\Exception\InvalidNumberException;
use Tobento\Service\Money\Exception\OverflowException;

/**
 * Immutable arbitrary precision decimal number.
 */
interface NumberInterface extends Stringable, JsonSerializable
{
    /**
     * Returns the value of the number.
     *
     * @return numeric-string
     */
    public function value(): string;

    /**
     * Returns the number of digits after the decimal point.
     *
     * @return int
     */
    public function scale(): int;

    /**
     * Returns a new instance with the specified number added.
     *
     * @param NumberInterface|string|int $num
     * @return static
     * @throws InvalidNumberException
     */
    public function plus(NumberInterface|string|int $num): static;

    /**
     * Returns a new instance with the specified number subtracted.
     *
     * @param NumberInterface|string|int $num
     * @return static
     * @throws InvalidNumberException
     */
    public function minus(NumberInterface|string|int $num): static;

    /**
     * Returns a new instance multiplied by the specified number.
     *
     * @param NumberInterface|string|int $num
     * @return static
     * @throws InvalidNumberException
     */
    public function multiply(NumberInterface|string|int $num): static;

    /**
     * Returns a new instance divided by the specified number.
     * Trailing zeros of the result are removed.
     *
     * @param NumberInterface|string|int $num
     * @param int $scale The maximum number of digits after the decimal point.
     * @param RoundingMode $mode
     * @return static
     * @throws InvalidArgumentException If the number is zero or the scale is negative.
     */
    public function divide(
        NumberInterface|string|int $num,
        int $scale = 16,
        RoundingMode $mode = RoundingMode::HalfAwayFromZero,
    ): static;

    /**
     * Returns a new instance rounded to the specified precision.
     *
     * @param int $precision The number of digits after the decimal point.
     * @param RoundingMode $mode
     * @return static
     */
    public function round(int $precision = 0, RoundingMode $mode = RoundingMode::HalfAwayFromZero): static;

    /**
     * Returns a new instance rounded to the specified step such as 0.05.
     *
     * @param NumberInterface|string|int $step
     * @param RoundingMode $mode
     * @return static
     * @throws InvalidArgumentException If the step is zero.
     */
    public function roundToStep(
        NumberInterface|string|int $step,
        RoundingMode $mode = RoundingMode::HalfAwayFromZero,
    ): static;

    /**
     * Returns the number split by the ratios, keyed like the ratios. The shares add up exactly
     * to the number. Each share is rounded by the mode, the difference to the number is given out
     * one unit (the step or the smallest decimal) at a time to the shares rounded the most,
     * so no share differs more than one unit from its exact share. On a tie the earlier shares get more.
     * E.g. 8.00 by [1, 1, 1] with the step 0.05: 2.70, 2.65, 2.65.
     *
     * @param array<array-key, NumberInterface|string|int> $ratios E.g. [1, 1, 1] for three equal parts or [70, 30].
     * @param null|int $precision If set, the shares are rounded to the decimals, e.g. 2 for CHF.
     * @param null|NumberInterface|string|int $step If set, each share is a multiple of the step, e.g. '0.05'.
     *     The number must be a multiple of the step.
     * @param RoundingMode $mode
     * @return array<array-key, static>
     * @throws InvalidArgumentException If no ratios are given, their total is zero, the precision is negative,
     *     the step is zero or the number is not a multiple of the step.
     */
    public function allocate(
        array $ratios,
        null|int $precision = null,
        null|NumberInterface|string|int $step = null,
        RoundingMode $mode = RoundingMode::HalfAwayFromZero,
    ): array;

    /**
     * Returns a new instance with the absolute value.
     *
     * @return static
     */
    public function abs(): static;

    /**
     * Returns a new instance with the sign inverted.
     *
     * @return static
     */
    public function negate(): static;

    /**
     * Compares the number with the specified number.
     * Returns -1 if lower, 0 if equal and 1 if greater.
     *
     * @param NumberInterface|string|int $num
     * @return int
     * @throws InvalidNumberException
     */
    public function compare(NumberInterface|string|int $num): int;

    /**
     * Returns true if the number is equal to the specified number, otherwise false.
     *
     * @param NumberInterface|string|int $num
     * @return bool
     * @throws InvalidNumberException
     */
    public function equals(NumberInterface|string|int $num): bool;

    /**
     * Returns true if the number is zero, otherwise false.
     *
     * @return bool
     */
    public function isZero(): bool;

    /**
     * Returns true if the number is lower than zero, otherwise false.
     *
     * @return bool
     */
    public function isNegative(): bool;

    /**
     * Returns true if the number is greater than zero, otherwise false.
     *
     * @return bool
     */
    public function isPositive(): bool;

    /**
     * Returns the number in minor units such as cents, e.g. '108.10' with 2 decimals to 10810.
     * The number is rounded to the decimals first. Used for payment gateways.
     *
     * @param int $decimals The decimals of the currency such as 2 for CHF, 0 for JPY.
     * @param RoundingMode $mode
     * @return int
     * @throws OverflowException If the result does not fit into an integer.
     */
    public function toMinorUnits(int $decimals, RoundingMode $mode = RoundingMode::HalfAwayFromZero): int;

    /**
     * Returns the number as float. Use for display purposes only.
     *
     * @return float
     */
    public function toFloat(): float;
}