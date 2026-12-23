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

use Countable;
use IteratorAggregate;
use JsonSerializable;
use Tobento\Service\Money\Exception\CurrencyMismatchException;

/**
 * Prices that add up, e.g. the totals of the lines of a cart or the parts of a split price.
 * Not alternatives to pick one of, see PricesInterface.
 *
 * @extends IteratorAggregate<array-key, PriceInterface>
 */
interface LinePricesInterface extends IteratorAggregate, Countable, JsonSerializable
{
    /**
     * Returns a new instance with the prices of the specified line prices added after the prices,
     * e.g. the totals after the item totals. The keys of the prices are kept, the added prices get the next int keys,
     * so prices with the same key never replace each other.
     *
     * @param LinePricesInterface ...$linePrices
     * @return static
     * @throws CurrencyMismatchException If the added prices are in another currency.
     */
    public function withAdded(LinePricesInterface ...$linePrices): static;

    /**
     * Returns true if a price with the specified key exists, otherwise false.
     *
     * @param int|string $key
     * @return bool
     */
    public function has(int|string $key): bool;

    /**
     * Returns the price by key or null if not found.
     *
     * @param int|string $key
     * @return null|PriceInterface
     */
    public function get(int|string $key): null|PriceInterface;

    /**
     * Returns all prices, keyed as given, e.g. by line key.
     *
     * @return array<array-key, PriceInterface>
     */
    public function all(): array;

    /**
     * Returns all prices as arrays, keyed as given, e.g. for json.
     *
     * @return array<array-key, array<string, mixed>>
     */
    public function toArray(): array;
}