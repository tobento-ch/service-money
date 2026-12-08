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
 * Taxes
 */
class Taxes implements TaxesInterface
{
    /**
     * @var array<int|string, TaxInterface>
     */
    protected array $taxes = [];

    /**
     * Create a new Taxes.
     *
     * @param TaxInterface ...$taxes
     */
    public function __construct(TaxInterface ...$taxes)
    {
        foreach ($taxes as $tax) {
            $this->taxes[$tax->id()] = $tax;
        }
    }

    /**
     * Returns a new instance with the specified taxes replacing all taxes.
     *
     * @param TaxInterface ...$taxes
     * @return static
     */
    public function withTaxes(TaxInterface ...$taxes): static
    {
        $new = clone $this;
        $new->taxes = [];

        foreach ($taxes as $tax) {
            $new->taxes[$tax->id()] = $tax;
        }

        return $new;
    }

    /**
     * Returns a new instance with the specified taxes added (replaced if same id).
     *
     * @param TaxInterface ...$taxes
     * @return static
     */
    public function withAddedTax(TaxInterface ...$taxes): static
    {
        $new = clone $this;

        foreach ($taxes as $tax) {
            $new->taxes[$tax->id()] = $tax;
        }

        return $new;
    }

    /**
     * Returns a new instance without the taxes with the specified ids.
     *
     * @param int|string ...$ids
     * @return static
     */
    public function withoutTax(int|string ...$ids): static
    {
        $new = clone $this;

        foreach ($ids as $id) {
            unset($new->taxes[$id]);
        }

        return $new;
    }

    /**
     * Returns a new instance with the taxes the callback returns true for.
     *
     * @param callable(TaxInterface): bool $callback
     * @return static
     */
    public function filter(callable $callback): static
    {
        $new = clone $this;
        $new->taxes = array_filter($this->taxes, $callback);
        return $new;
    }

    /**
     * Returns true if a tax with the specified id exists, otherwise false.
     *
     * @param int|string $id
     * @return bool
     */
    public function has(int|string $id): bool
    {
        return isset($this->taxes[$id]);
    }

    /**
     * Returns the tax by id or null if not found.
     *
     * @param int|string $id
     * @return null|TaxInterface
     */
    public function get(int|string $id): null|TaxInterface
    {
        return $this->taxes[$id] ?? null;
    }

    /**
     * Returns all taxes indexed by id.
     *
     * @return array<int|string, TaxInterface>
     */
    public function all(): array
    {
        return $this->taxes;
    }

    /**
     * Returns all taxes as arrays, indexed by their id, e.g. for json.
     *
     * @return array<int|string, array<string, mixed>>
     */
    public function toArray(): array
    {
        return array_map(fn (TaxInterface $tax): array => $tax->toArray(), $this->taxes);
    }

    /**
     * Returns all taxes as arrays for json.
     *
     * @return array<int|string, array<string, mixed>>
     */
    public function jsonSerialize(): array
    {
        return $this->toArray();
    }

    /**
     * Returns the number of taxes.
     *
     * @return int
     */
    public function count(): int
    {
        return count($this->taxes);
    }

    /**
     * Returns an iterator for the taxes.
     *
     * @return Traversable<int|string, TaxInterface>
     */
    public function getIterator(): Traversable
    {
        return new ArrayIterator($this->taxes);
    }
}