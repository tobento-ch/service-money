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

use Countable;
use IteratorAggregate;
use JsonSerializable;
use RoundingMode;

/**
 * Immutable collection of numbers with aggregations such as sum, min, max and avg.
 *
 * @extends IteratorAggregate<int, NumberInterface>
 */
interface NumbersInterface extends IteratorAggregate, Countable, JsonSerializable
{
    /**
     * Returns a new instance with the specified numbers added.
     *
     * @param NumberInterface ...$numbers
     * @return static
     */
    public function withAddedNumber(NumberInterface ...$numbers): static;

    /**
     * Returns a new instance without the specified numbers (the same instances).
     * Use filter() to remove numbers by value.
     *
     * @param NumberInterface ...$numbers
     * @return static
     */
    public function withoutNumber(NumberInterface ...$numbers): static;

    /**
     * Returns a new instance with the filtered numbers.
     *
     * @param callable(NumberInterface): bool $callback
     * @return static
     */
    public function filter(callable $callback): static;

    /**
     * Returns a new instance with the mapped numbers.
     *
     * @param callable(NumberInterface): NumberInterface $callback
     * @return static
     */
    public function map(callable $callback): static;

    /**
     * Returns the sum of all numbers, zero if empty.
     *
     * @return NumberInterface
     */
    public function sum(): NumberInterface;

    /**
     * Returns the smallest number (the first one if equal) or null if empty.
     *
     * @return null|NumberInterface
     */
    public function min(): null|NumberInterface;

    /**
     * Returns the largest number (the first one if equal) or null if empty.
     *
     * @return null|NumberInterface
     */
    public function max(): null|NumberInterface;

    /**
     * Returns the average of all numbers or null if empty. Divided like NumberInterface::divide().
     *
     * @param int $scale The maximum number of digits after the decimal point.
     * @param RoundingMode $mode
     * @return null|NumberInterface
     */
    public function avg(int $scale = 16, RoundingMode $mode = RoundingMode::HalfAwayFromZero): null|NumberInterface;

    /**
     * Returns the first number or null if empty.
     *
     * @return null|NumberInterface
     */
    public function first(): null|NumberInterface;

    /**
     * Returns all numbers.
     *
     * @return array<int, NumberInterface>
     */
    public function all(): array;
}