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
 * TaxClassesInterface
 *
 * @extends IteratorAggregate<int|string, TaxClassInterface>
 */
interface TaxClassesInterface extends IteratorAggregate, Countable, JsonSerializable
{
    /**
     * Returns a new instance with the specified classes replacing all classes.
     *
     * @param TaxClassInterface ...$classes
     * @return static
     */
    public function withClasses(TaxClassInterface ...$classes): static;

    /**
     * Returns a new instance with the specified classes added (replaced if same id).
     *
     * @param TaxClassInterface ...$classes
     * @return static
     */
    public function withAddedClass(TaxClassInterface ...$classes): static;

    /**
     * Returns a new instance without the classes with the specified ids.
     *
     * @param int|string ...$ids
     * @return static
     */
    public function withoutClass(int|string ...$ids): static;

    /**
     * Returns true if a class with the specified id exists, otherwise false.
     *
     * @param int|string $id
     * @return bool
     */
    public function has(int|string $id): bool;

    /**
     * Returns the class by id or null if not found.
     *
     * @param int|string $id
     * @return null|TaxClassInterface
     */
    public function get(int|string $id): null|TaxClassInterface;

    /**
     * Returns a new instance with the active classes only, or the inactive ones.
     *
     * @param bool $active False for the inactive classes.
     * @return static
     */
    public function active(bool $active = true): static;

    /**
     * Returns a new instance sorted by priority, highest first by default.
     *
     * @param bool $ascending True for the lowest priority first.
     * @return static
     */
    public function sortByPriority(bool $ascending = false): static;

    /**
     * Returns a new instance with the classes the callback returns true for.
     *
     * @param callable(TaxClassInterface): bool $callback
     * @return static
     */
    public function filter(callable $callback): static;

    /**
     * Returns a new instance with the classes sorted by the callback.
     *
     * @param callable(TaxClassInterface, TaxClassInterface): int $callback
     * @return static
     */
    public function sort(callable $callback): static;

    /**
     * Returns all classes as arrays, indexed by their id, e.g. to store them or for json. createTaxClassesFromArray() of the TaxClassesFactory creates them again.
     *
     * @return array<int|string, array<string, mixed>>
     */
    public function toArray(): array;

    /**
     * Returns all classes indexed by id.
     *
     * @return array<int|string, TaxClassInterface>
     */
    public function all(): array;
}