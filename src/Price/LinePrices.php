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

namespace Tobento\Service\Money\Price;

use ArrayIterator;
use Tobento\Service\Money\Exception\CurrencyMismatchException;
use Traversable;

/**
 * Prices that add up, e.g. the totals of the lines of a cart or the parts of a split price.
 */
class LinePrices implements LinePricesInterface
{
    /**
     * @var array<array-key, PriceInterface>
     */
    protected array $prices = [];

    /**
     * Create a new LinePrices.
     *
     * The prices are not checked to be a PriceInterface, as they always come from code,
     * a wrong item is a bug which the PHP error reveals.
     *
     * @param array<array-key, PriceInterface> $prices Keyed or not, e.g. by line key: ['pen' => $penPrice, 'book' => $bookPrice].
     * @throws CurrencyMismatchException If the prices are not all in the same currency.
     */
    public function __construct(array $prices = [])
    {
        $this->ensureSameCurrency($prices);
        $this->prices = $prices;
    }

    /**
     * Returns a new instance with the prices of the specified line prices added after the prices,
     * e.g. the totals after the item totals. The keys of the prices are kept, the added prices get the next int keys,
     * so prices with the same key never replace each other.
     *
     * @param LinePricesInterface ...$linePrices
     * @return static
     * @throws CurrencyMismatchException If the added prices are in another currency.
     */
    public function withAdded(LinePricesInterface ...$linePrices): static
    {
        $prices = $this->all();

        foreach ($linePrices as $added) {
            foreach ($added->all() as $price) {
                $prices[] = $price;
            }
        }

        $this->ensureSameCurrency($prices);

        $new = clone $this;
        $new->prices = $prices;
        return $new;
    }

    /**
     * Returns true if a price with the specified key exists, otherwise false.
     *
     * @param int|string $key
     * @return bool
     */
    public function has(int|string $key): bool
    {
        return isset($this->prices[$key]);
    }

    /**
     * Returns the price by key or null if not found.
     *
     * @param int|string $key
     * @return null|PriceInterface
     */
    public function get(int|string $key): null|PriceInterface
    {
        return $this->prices[$key] ?? null;
    }

    /**
     * Returns all prices, keyed as given, e.g. by line key.
     *
     * @return array<array-key, PriceInterface>
     */
    public function all(): array
    {
        return $this->prices;
    }

    /**
     * Returns all prices as arrays, keyed as given, e.g. for json.
     *
     * @return array<array-key, array<string, mixed>>
     */
    public function toArray(): array
    {
        return array_map(fn (PriceInterface $price): array => $price->toArray(), $this->all());
    }

    /**
     * Returns all prices as arrays for json.
     *
     * @return array<array-key, array<string, mixed>>
     */
    public function jsonSerialize(): array
    {
        return $this->toArray();
    }

    /**
     * Returns the number of prices.
     *
     * @return int
     */
    public function count(): int
    {
        return count($this->all());
    }

    /**
     * Returns an iterator for the prices.
     *
     * @return Traversable<array-key, PriceInterface>
     */
    public function getIterator(): Traversable
    {
        return new ArrayIterator($this->all());
    }

    /**
     * Ensures the prices are all in the same currency.
     *
     * @param array<array-key, PriceInterface> $prices
     * @return void
     */
    protected function ensureSameCurrency(array $prices): void
    {
        $currencyKey = null;

        foreach ($prices as $price) {
            $currencyKey ??= $price->currencyKey();

            if ($price->currencyKey() !== $currencyKey) {
                throw new CurrencyMismatchException($currencyKey, $price->currencyKey());
            }
        }
    }
}