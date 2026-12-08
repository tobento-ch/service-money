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
 * Taxes by their id, in the order added. A tax with the same id replaces the existing one.
 *
 * @extends IteratorAggregate<int|string, TaxInterface>
 */
interface TaxesInterface extends IteratorAggregate, Countable, JsonSerializable
{
    /**
     * Returns a new instance with the specified taxes replacing all taxes.
     *
     * @param TaxInterface ...$taxes
     * @return static
     */
    public function withTaxes(TaxInterface ...$taxes): static;

    /**
     * Returns a new instance with the specified taxes added (replaced if same id).
     *
     * @param TaxInterface ...$taxes
     * @return static
     */
    public function withAddedTax(TaxInterface ...$taxes): static;

    /**
     * Returns a new instance without the taxes with the specified ids.
     *
     * @param int|string ...$ids
     * @return static
     */
    public function withoutTax(int|string ...$ids): static;

    /**
     * Returns a new instance with the taxes the callback returns true for.
     *
     * @param callable(TaxInterface): bool $callback
     * @return static
     */
    public function filter(callable $callback): static;

    /**
     * Returns true if a tax with the specified id exists, otherwise false.
     *
     * @param int|string $id
     * @return bool
     */
    public function has(int|string $id): bool;

    /**
     * Returns the tax by id or null if not found.
     *
     * @param int|string $id
     * @return null|TaxInterface
     */
    public function get(int|string $id): null|TaxInterface;

    /**
     * Returns all taxes indexed by id.
     *
     * @return array<int|string, TaxInterface>
     */
    public function all(): array;

    /**
     * Returns all taxes as arrays, indexed by their id, e.g. for json.
     *
     * @return array<int|string, array<string, mixed>>
     */
    public function toArray(): array;
}