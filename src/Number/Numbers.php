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

use ArrayIterator;
use RoundingMode;
use Traversable;

/**
 * Immutable collection of numbers with aggregations such as sum, min, max and avg.
 */
class Numbers implements NumbersInterface
{
    /**
     * @var array<int, NumberInterface>
     */
    protected array $numbers = [];

    /**
     * Create a new Numbers.
     *
     * @param NumberInterface ...$numbers
     */
    public function __construct(NumberInterface ...$numbers)
    {
        $this->numbers = array_values($numbers);
    }

    /**
     * Returns a new instance with the specified numbers added.
     *
     * @param NumberInterface ...$numbers
     * @return static
     */
    public function withAddedNumber(NumberInterface ...$numbers): static
    {
        $new = clone $this;

        foreach ($numbers as $number) {
            $new->numbers[] = $number;
        }

        return $new;
    }

    /**
     * Returns a new instance without the specified numbers (the same instances).
     * Use filter() to remove numbers by value.
     *
     * @param NumberInterface ...$numbers
     * @return static
     */
    public function withoutNumber(NumberInterface ...$numbers): static
    {
        $new = clone $this;
        $new->numbers = array_values(array_filter(
            $this->numbers,
            fn (NumberInterface $number): bool => !in_array($number, $numbers, true)
        ));

        return $new;
    }

    /**
     * Returns a new instance with the filtered numbers.
     *
     * @param callable(NumberInterface): bool $callback
     * @return static
     */
    public function filter(callable $callback): static
    {
        $new = clone $this;
        $new->numbers = array_values(array_filter($this->numbers, $callback));

        return $new;
    }

    /**
     * Returns a new instance with the mapped numbers.
     *
     * @param callable(NumberInterface): NumberInterface $callback
     * @return static
     */
    public function map(callable $callback): static
    {
        $new = clone $this;
        $new->numbers = array_map(fn (NumberInterface $number): NumberInterface => $callback($number), $this->numbers);

        return $new;
    }

    /**
     * Returns the sum of all numbers, zero if empty.
     *
     * @return NumberInterface
     */
    public function sum(): NumberInterface
    {
        $sum = new Number('0');

        foreach ($this->numbers as $number) {
            $sum = $sum->plus($number);
        }

        return $sum;
    }

    /**
     * Returns the smallest number (the first one if equal) or null if empty.
     *
     * @return null|NumberInterface
     */
    public function min(): null|NumberInterface
    {
        $min = null;

        foreach ($this->numbers as $number) {
            if ($min === null || $number->compare($min) < 0) {
                $min = $number;
            }
        }

        return $min;
    }

    /**
     * Returns the largest number (the first one if equal) or null if empty.
     *
     * @return null|NumberInterface
     */
    public function max(): null|NumberInterface
    {
        $max = null;

        foreach ($this->numbers as $number) {
            if ($max === null || $number->compare($max) > 0) {
                $max = $number;
            }
        }

        return $max;
    }

    /**
     * Returns the average of all numbers or null if empty. Divided like NumberInterface::divide().
     *
     * @param int $scale The maximum number of digits after the decimal point.
     * @param RoundingMode $mode
     * @return null|NumberInterface
     */
    public function avg(int $scale = 16, RoundingMode $mode = RoundingMode::HalfAwayFromZero): null|NumberInterface
    {
        if ($this->count() === 0) {
            return null;
        }

        return $this->sum()->divide($this->count(), $scale, $mode);
    }

    /**
     * Returns the first number or null if empty.
     *
     * @return null|NumberInterface
     */
    public function first(): null|NumberInterface
    {
        return $this->numbers[0] ?? null;
    }

    /**
     * Returns all numbers.
     *
     * @return array<int, NumberInterface>
     */
    public function all(): array
    {
        return $this->numbers;
    }

    /**
     * Returns the number of numbers.
     *
     * @return int
     */
    public function count(): int
    {
        return count($this->numbers);
    }

    /**
     * Returns an iterator for the numbers.
     *
     * @return Traversable<int, NumberInterface>
     */
    public function getIterator(): Traversable
    {
        return new ArrayIterator($this->numbers);
    }

    /**
     * Returns the numbers serialized by themselves, e.g. ['19.90', '5.95'].
     *
     * @return array<int, mixed>
     */
    public function jsonSerialize(): array
    {
        return array_map(fn (NumberInterface $number): mixed => $number->jsonSerialize(), $this->numbers);
    }
}