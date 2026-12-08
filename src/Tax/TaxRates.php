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

use ArrayIterator;
use Traversable;

/**
 * TaxRates
 */
class TaxRates implements TaxRatesInterface
{
    /**
     * @var array<int, TaxRateInterface>
     */
    protected array $rates = [];

    /**
     * Create a new TaxRates.
     *
     * @param TaxRateInterface ...$rates
     */
    public function __construct(TaxRateInterface ...$rates)
    {
        $this->rates = array_values($rates);
    }

    /**
     * Returns a new instance with the specified rates replacing all rates.
     *
     * @param TaxRateInterface ...$rates
     * @return static
     */
    public function withRates(TaxRateInterface ...$rates): static
    {
        $new = clone $this;
        $new->rates = array_values($rates);
        return $new;
    }

    /**
     * Returns a new instance with the specified rates added.
     *
     * @param TaxRateInterface ...$rates
     * @return static
     */
    public function withAddedRate(TaxRateInterface ...$rates): static
    {
        $new = clone $this;

        foreach ($rates as $rate) {
            $new->rates[] = $rate;
        }

        return $new;
    }

    /**
     * Returns a new instance without the specified rates (the same instances).
     *
     * @param TaxRateInterface ...$rates
     * @return static
     */
    public function withoutRate(TaxRateInterface ...$rates): static
    {
        $new = clone $this;
        $new->rates = array_values(array_filter(
            $this->rates,
            fn (TaxRateInterface $rate): bool => !in_array($rate, $rates, true)
        ));
        return $new;
    }

    /**
     * Returns a new instance with the rates of the specified tax class only.
     *
     * @param int|string $classId
     * @return static
     */
    public function filterClass(int|string $classId): static
    {
        // as strings, so a stored class id '1' and 1 are the same class:
        return $this->filter(fn (TaxRateInterface $rate): bool => (string)$rate->classId() === (string)$classId);
    }

    /**
     * Returns a new instance with the rates matching the location only.
     *
     * @param TaxLocation $location
     * @return static
     */
    public function filterLocation(TaxLocation $location): static
    {
        return $this->filter(fn (TaxRateInterface $rate): bool => $rate->matches($location));
    }

    /**
     * Returns a new instance with the rates the callback returns true for.
     *
     * @param callable(TaxRateInterface): bool $callback
     * @return static
     */
    public function filter(callable $callback): static
    {
        $new = clone $this;
        $new->rates = array_values(array_filter($this->rates, $callback));
        return $new;
    }

    /**
     * Returns a new instance sorted by priority, highest first by default.
     *
     * @param bool $ascending True for the lowest priority first.
     * @return static
     */
    public function sortByPriority(bool $ascending = false): static
    {
        $new = clone $this;
        usort(
            $new->rates,
            fn (TaxRateInterface $a, TaxRateInterface $b): int => $ascending
                ? $a->priority() <=> $b->priority()
                : $b->priority() <=> $a->priority()
        );
        return $new;
    }

    /**
     * Returns all rates as arrays, e.g. to store them or for json. createTaxRatesFromArray() of the TaxRatesFactory creates them again.
     *
     * @return array<int, array<string, mixed>>
     */
    public function toArray(): array
    {
        return array_map(fn (TaxRateInterface $rate): array => $rate->toArray(), $this->rates);
    }

    /**
     * Returns all rates as arrays for json.
     *
     * @return array<int, array<string, mixed>>
     */
    public function jsonSerialize(): array
    {
        return $this->toArray();
    }

    /**
     * Returns all rates.
     *
     * @return array<int, TaxRateInterface>
     */
    public function all(): array
    {
        return $this->rates;
    }

    /**
     * Returns the number of rates.
     *
     * @return int
     */
    public function count(): int
    {
        return count($this->rates);
    }

    /**
     * Returns an iterator for the rates.
     *
     * @return Traversable<int, TaxRateInterface>
     */
    public function getIterator(): Traversable
    {
        return new ArrayIterator($this->rates);
    }
}