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

use RoundingMode;
use Tobento\Service\Money\Exception\InvalidArgumentException;
use Tobento\Service\Money\Exception\InvalidNumberException;
use Tobento\Service\Money\Exception\OverflowException;

/**
 * Immutable arbitrary precision decimal number using bcmath.
 */
final class Number implements NumberInterface
{
    /**
     * @var numeric-string
     */
    private string $value;

    /**
     * Create a new Number.
     *
     * @param string|int $value A decimal number such as '12.50', '-3' or 12.
     * @throws InvalidNumberException
     */
    public function __construct(string|int $value)
    {
        $this->value = static::canonicalize($value);
    }

    /**
     * Returns the value of the number.
     *
     * @return numeric-string
     */
    public function value(): string
    {
        return $this->value;
    }

    /**
     * Returns the number of digits after the decimal point.
     *
     * @return int
     */
    public function scale(): int
    {
        return static::scaleOf($this->value);
    }

    /**
     * Returns a new instance with the specified number added.
     *
     * @param NumberInterface|string|int $num
     * @return static
     * @throws InvalidNumberException
     */
    public function plus(NumberInterface|string|int $num): static
    {
        $num = static::toValue($num);
        $scale = max($this->scale(), static::scaleOf($num));

        return new static(bcadd($this->value, $num, $scale));
    }

    /**
     * Returns a new instance with the specified number subtracted.
     *
     * @param NumberInterface|string|int $num
     * @return static
     * @throws InvalidNumberException
     */
    public function minus(NumberInterface|string|int $num): static
    {
        $num = static::toValue($num);
        $scale = max($this->scale(), static::scaleOf($num));

        return new static(bcsub($this->value, $num, $scale));
    }

    /**
     * Returns a new instance multiplied by the specified number.
     *
     * @param NumberInterface|string|int $num
     * @return static
     * @throws InvalidNumberException
     */
    public function multiply(NumberInterface|string|int $num): static
    {
        $num = static::toValue($num);
        $scale = $this->scale() + static::scaleOf($num);

        return new static(bcmul($this->value, $num, $scale));
    }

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
    ): static {
        static::ensurePrecision($scale);

        $divisor = static::toValue($num);

        if (static::isZeroValue($divisor)) {
            throw new InvalidArgumentException('Cannot divide by zero');
        }

        // enough extra decimals, so the cut off digits cannot change the rounding:
        // the divisor digits, the decimals of the number and two more.
        $extra = strlen(ltrim(str_replace(['-', '.'], '', $divisor), '0')) + $this->scale() + 2;

        $value = bcround(bcdiv($this->value, $divisor, $scale + $extra), $scale, $mode);

        return new static(static::stripTrailingZeros($value));
    }

    /**
     * Returns a new instance rounded to the specified precision.
     *
     * @param int $precision The number of digits after the decimal point.
     * @param RoundingMode $mode
     * @return static
     */
    public function round(int $precision = 0, RoundingMode $mode = RoundingMode::HalfAwayFromZero): static
    {
        static::ensurePrecision($precision);

        return new static(bcround($this->value, $precision, $mode));
    }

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
    ): static {
        $step = static::absValue(static::toValue($step));

        if (static::isZeroValue($step)) {
            throw new InvalidArgumentException('Round step must not be zero');
        }

        return $this->divide($step, 0, $mode)->multiply($step);
    }

    /**
     * Returns the number split by the ratios, keyed like the ratios. The shares add up exactly
     * to the number. Each share is rounded by the mode, the difference to the number is given out
     * one unit (the step or the smallest decimal) at a time to the shares rounded the most,
     * so no share differs more than one unit from its exact share. On a tie the earlier shares get more.
     *
     * @param array<array-key, NumberInterface|string|int> $ratios E.g. [1, 1, 1] for three equal parts or [70, 30].
     * @param null|int $precision If set, the shares are rounded to the decimals, e.g. 2 for CHF.
     * @param null|NumberInterface|string|int $step If set, each share is a multiple of the step, e.g. '0.05'.
     * @param RoundingMode $mode
     * @return array<array-key, static>
     * @throws InvalidArgumentException
     */
    public function allocate(
        array $ratios,
        null|int $precision = null,
        null|NumberInterface|string|int $step = null,
        RoundingMode $mode = RoundingMode::HalfAwayFromZero,
    ): array {
        if (empty($ratios)) {
            throw new InvalidArgumentException('Cannot allocate without ratios');
        }

        if ($precision !== null) {
            static::ensurePrecision($precision);
        }

        // the ratios and their total:
        $values = [];
        $total = new static('0');

        foreach ($ratios as $key => $ratio) {
            $values[$key] = new static(static::toValue($ratio));
            $total = $total->plus($values[$key]);
        }

        if ($total->isZero()) {
            throw new InvalidArgumentException('Cannot allocate by ratios with a zero total');
        }

        // every share including the remainder is a multiple of the step if the number is:
        if ($step !== null) {
            $step = new static(static::absValue(static::toValue($step)));

            if ($step->isZero()) {
                throw new InvalidArgumentException('Allocate step must not be zero');
            }

            if (!$this->roundToStep($step)->equals($this)) {
                throw new InvalidArgumentException(sprintf(
                    'Number [%s] is not a multiple of the step [%s]',
                    $this->value,
                    $step->value(),
                ));
            }
        }

        // the unit given out: the step or the smallest decimal, e.g. 0.01 for 2 decimals:
        $unit = match (true) {
            $step !== null => $step,
            $precision !== null => new static($precision === 0 ? '1' : '0.'.str_repeat('0', $precision - 1).'1'),
            default => null,
        };

        // a negative number is allocated as positive and negated, so the earlier shares get more on a tie:
        if ($this->isNegative()) {
            return array_map(
                fn (Number $share): static => $share->negate(),
                $this->negate()->allocate($ratios, $precision, $step, $mode),
            );
        }

        // the shares rounded by the mode, and how much each was rounded down (negative if up):
        $shares = [];
        $roundedDown = [];
        $sum = new static('0');
        $largestKey = null;

        foreach ($values as $key => $ratio) {
            $exact = $this->multiply($ratio)->divide($total);
            $share = $exact;

            if ($step !== null) {
                $share = $share->roundToStep($step, $mode);
            }

            if ($precision !== null) {
                $share = $share->round($precision, $mode);
            }

            $shares[$key] = $share;
            $roundedDown[$key] = $exact->minus($share);
            $sum = $sum->plus($share);

            if ($largestKey === null || $ratio->abs()->compare($values[$largestKey]->abs()) > 0) {
                $largestKey = $key;
            }
        }

        $difference = $this->minus($sum);

        // give out the difference one unit at a time to the shares rounded the most:
        if ($unit !== null && !$difference->isZero()) {
            $units = $difference->abs()->divide($unit, 0, RoundingMode::TowardsZero);
            $count = $units->toMinorUnits(0);
            $add = $difference->isPositive();
            $order = array_keys($shares);
            $positions = array_flip($order);

            // too little: the shares rounded down the most first, the earlier on a tie.
            // too much: the shares rounded up the most first, the later on a tie.
            usort($order, function (int|string $a, int|string $b) use ($roundedDown, $positions, $add): int {
                $compare = $add
                    ? $roundedDown[$b]->compare($roundedDown[$a])
                    : $roundedDown[$a]->compare($roundedDown[$b]);

                if ($compare !== 0) {
                    return $compare;
                }

                return $add ? $positions[$a] <=> $positions[$b] : $positions[$b] <=> $positions[$a];
            });

            for ($i = 0; $i < $count; $i++) {
                $key = $order[$i % count($order)];
                $shares[$key] = $add ? $shares[$key]->plus($unit) : $shares[$key]->minus($unit);
            }

            $difference = $difference->minus($add ? $unit->multiply($count) : $unit->multiply($count)->negate());
        }

        // a rest smaller than the unit, e.g. without precision, goes to the largest share:
        if (!$difference->isZero()) {
            $shares[$largestKey] = $shares[$largestKey]->plus($difference);
        }

        // the same decimals for all shares, e.g. 0.30 and not 0.3, only padded to not change a rest:
        if ($precision !== null) {
            foreach ($shares as $key => $share) {
                if ($share->scale() < $precision) {
                    $shares[$key] = $share->round($precision);
                }
            }
        }

        return $shares;
    }

    /**
     * Returns a new instance with the absolute value.
     *
     * @return static
     */
    public function abs(): static
    {
        return new static(static::absValue($this->value));
    }

    /**
     * Returns a new instance with the sign inverted.
     *
     * @return static
     */
    public function negate(): static
    {
        return new static(bcmul($this->value, '-1', $this->scale()));
    }

    /**
     * Compares the number with the specified number.
     * Returns -1 if lower, 0 if equal and 1 if greater.
     *
     * @param NumberInterface|string|int $num
     * @return int
     * @throws InvalidNumberException
     */
    public function compare(NumberInterface|string|int $num): int
    {
        $num = static::toValue($num);

        return bccomp($this->value, $num, max($this->scale(), static::scaleOf($num)));
    }

    /**
     * Returns true if the number is equal to the specified number, otherwise false.
     *
     * @param NumberInterface|string|int $num
     * @return bool
     * @throws InvalidNumberException
     */
    public function equals(NumberInterface|string|int $num): bool
    {
        return $this->compare($num) === 0;
    }

    /**
     * Returns true if the number is zero, otherwise false.
     *
     * @return bool
     */
    public function isZero(): bool
    {
        return static::isZeroValue($this->value);
    }

    /**
     * Returns true if the number is lower than zero, otherwise false.
     *
     * @return bool
     */
    public function isNegative(): bool
    {
        return str_starts_with($this->value, '-');
    }

    /**
     * Returns true if the number is greater than zero, otherwise false.
     *
     * @return bool
     */
    public function isPositive(): bool
    {
        return !$this->isNegative() && !$this->isZero();
    }

    /**
     * Returns the number in minor units such as cents, e.g. '108.10' with 2 decimals to 10810.
     * The number is rounded to the decimals first. Used for payment gateways.
     *
     * @param int $decimals The decimals of the currency such as 2 for CHF, 0 for JPY.
     * @param RoundingMode $mode
     * @return int
     * @throws OverflowException If the result does not fit into an integer.
     */
    public function toMinorUnits(int $decimals, RoundingMode $mode = RoundingMode::HalfAwayFromZero): int
    {
        $value = $this->round($decimals, $mode)->value();
        $negative = str_starts_with($value, '-');
        $digits = ltrim(str_replace(['-', '.'], '', $value), '0');
        $minor = $digits === '' ? '0' : ($negative ? '-'.$digits : $digits);

        if (bccomp($minor, (string)PHP_INT_MAX) === 1 || bccomp($minor, (string)PHP_INT_MIN) === -1) {
            throw new OverflowException(sprintf('Number [%s] in minor units does not fit into an integer', $value));
        }

        return (int)$minor;
    }

    /**
     * Returns the number as float. Use for display purposes only.
     *
     * @return float
     */
    public function toFloat(): float
    {
        return (float)$this->value;
    }

    /**
     * Returns the value of the number.
     *
     * @return string
     */
    public function __toString(): string
    {
        return $this->value;
    }

    /**
     * Returns the value of the number for json.
     *
     * @return string
     */
    public function jsonSerialize(): string
    {
        return $this->value;
    }

    /**
     * Returns the canonical value of the specified number.
     *
     * @param NumberInterface|string|int $num
     * @return numeric-string
     */
    private static function toValue(NumberInterface|string|int $num): string
    {
        if ($num instanceof NumberInterface) {
            return $num->value();
        }

        return static::canonicalize($num);
    }

    /**
     * Returns the canonical value: no plus sign, no leading zeros, no negative zero.
     * The scale (trailing zeros) is kept.
     *
     * @param string|int $value
     * @return numeric-string
     */
    private static function canonicalize(string|int $value): string
    {
        $string = trim((string)$value);

        if (!preg_match('/^([+-]?)(\d*)(?:\.(\d*))?$/', $string, $matches)
            || ($matches[2] === '' && ($matches[3] ?? '') === '')
        ) {
            throw new InvalidNumberException($value);
        }

        $integer = ltrim($matches[2], '0');
        $integer = $integer === '' ? '0' : $integer;
        $fraction = $matches[3] ?? '';
        $canonical = $fraction === '' ? $integer : $integer.'.'.$fraction;

        if ($matches[1] === '-' && !static::isZeroValue($canonical)) {
            $canonical = '-'.$canonical;
        }

        /** @var numeric-string $canonical */
        return $canonical;
    }

    /**
     * Returns the scale of a canonical value.
     *
     * @param string $value
     * @return int
     */
    private static function scaleOf(string $value): int
    {
        $pos = strpos($value, '.');

        return $pos === false ? 0 : strlen($value) - $pos - 1;
    }

    /**
     * Returns the absolute value of a canonical value.
     *
     * @param string $value
     * @return numeric-string
     */
    private static function absValue(string $value): string
    {
        /** @var numeric-string */
        return ltrim($value, '-');
    }

    /**
     * Returns true if the canonical value is zero.
     *
     * @param string $value
     * @return bool
     */
    private static function isZeroValue(string $value): bool
    {
        return trim($value, '-0.') === '';
    }

    /**
     * Returns the value without trailing zeros after the decimal point.
     *
     * @param string $value
     * @return string
     */
    private static function stripTrailingZeros(string $value): string
    {
        if (!str_contains($value, '.')) {
            return $value;
        }

        return rtrim(rtrim($value, '0'), '.');
    }

    /**
     * Ensures a valid precision.
     *
     * @param int $precision
     * @return void
     */
    private static function ensurePrecision(int $precision): void
    {
        if ($precision < 0) {
            throw new InvalidArgumentException('Precision must be zero or greater');
        }
    }
}