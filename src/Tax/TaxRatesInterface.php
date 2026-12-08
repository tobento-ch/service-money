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

namespace Tobento\Service\Money\Tax;

use Countable;
use IteratorAggregate;
use JsonSerializable;

/**
 * TaxRatesInterface
 *
 * @extends IteratorAggregate<int, TaxRateInterface>
 */
interface TaxRatesInterface extends IteratorAggregate, Countable, JsonSerializable
{
    /**
     * Returns a new instance with the specified rates replacing all rates.
     *
     * @param TaxRateInterface ...$rates
     * @return static
     */
    public function withRates(TaxRateInterface ...$rates): static;

    /**
     * Returns a new instance with the specified rates added.
     *
     * @param TaxRateInterface ...$rates
     * @return static
     */
    public function withAddedRate(TaxRateInterface ...$rates): static;

    /**
     * Returns a new instance without the specified rates (the same instances).
     *
     * @param TaxRateInterface ...$rates
     * @return static
     */
    public function withoutRate(TaxRateInterface ...$rates): static;

    /**
     * Returns a new instance with the rates of the specified tax class only.
     *
     * @param int|string $classId
     * @return static
     */
    public function filterClass(int|string $classId): static;

    /**
     * Returns a new instance with the rates matching the location only.
     *
     * @param TaxLocation $location
     * @return static
     */
    public function filterLocation(TaxLocation $location): static;

    /**
     * Returns a new instance with the rates the callback returns true for.
     *
     * @param callable(TaxRateInterface): bool $callback
     * @return static
     */
    public function filter(callable $callback): static;

    /**
     * Returns a new instance sorted by priority, highest first by default.
     *
     * @param bool $ascending True for the lowest priority first.
     * @return static
     */
    public function sortByPriority(bool $ascending = false): static;

    /**
     * Returns all rates as arrays, e.g. to store them or for json. createTaxRatesFromArray() of the TaxRatesFactory creates them again.
     *
     * @return array<int, array<string, mixed>>
     */
    public function toArray(): array;

    /**
     * Returns all rates.
     *
     * @return array<int, TaxRateInterface>
     */
    public function all(): array;
}