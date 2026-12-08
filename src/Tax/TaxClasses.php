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
 * TaxClasses
 */
class TaxClasses implements TaxClassesInterface
{
    /**
     * @var array<int|string, TaxClassInterface>
     */
    protected array $classes = [];

    /**
     * Create a new TaxClasses.
     *
     * @param TaxClassInterface ...$classes
     */
    public function __construct(TaxClassInterface ...$classes)
    {
        foreach ($classes as $class) {
            $this->classes[$class->id()] = $class;
        }
    }

    /**
     * Returns a new instance with the specified classes replacing all classes.
     *
     * @param TaxClassInterface ...$classes
     * @return static
     */
    public function withClasses(TaxClassInterface ...$classes): static
    {
        $new = clone $this;
        $new->classes = [];

        foreach ($classes as $class) {
            $new->classes[$class->id()] = $class;
        }

        return $new;
    }

    /**
     * Returns a new instance with the specified classes added (replaced if same id).
     *
     * @param TaxClassInterface ...$classes
     * @return static
     */
    public function withAddedClass(TaxClassInterface ...$classes): static
    {
        $new = clone $this;

        foreach ($classes as $class) {
            $new->classes[$class->id()] = $class;
        }

        return $new;
    }

    /**
     * Returns a new instance without the classes with the specified ids.
     *
     * @param int|string ...$ids
     * @return static
     */
    public function withoutClass(int|string ...$ids): static
    {
        $new = clone $this;

        foreach ($ids as $id) {
            unset($new->classes[$id]);
        }

        return $new;
    }

    /**
     * Returns true if a class with the specified id exists, otherwise false.
     *
     * @param int|string $id
     * @return bool
     */
    public function has(int|string $id): bool
    {
        return isset($this->classes[$id]);
    }

    /**
     * Returns the class by id or null if not found.
     *
     * @param int|string $id
     * @return null|TaxClassInterface
     */
    public function get(int|string $id): null|TaxClassInterface
    {
        return $this->classes[$id] ?? null;
    }

    /**
     * Returns a new instance with the active classes only, or the inactive ones.
     *
     * @param bool $active False for the inactive classes.
     * @return static
     */
    public function active(bool $active = true): static
    {
        $new = clone $this;
        $new->classes = array_filter($this->classes, fn (TaxClassInterface $class): bool => $class->active() === $active);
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
        uasort(
            $new->classes,
            fn (TaxClassInterface $a, TaxClassInterface $b): int => $ascending
                ? $a->priority() <=> $b->priority()
                : $b->priority() <=> $a->priority()
        );
        return $new;
    }

    /**
     * Returns a new instance with the classes the callback returns true for.
     *
     * @param callable(TaxClassInterface): bool $callback
     * @return static
     */
    public function filter(callable $callback): static
    {
        $new = clone $this;
        $new->classes = array_filter($this->classes, $callback);
        return $new;
    }

    /**
     * Returns a new instance with the classes sorted by the callback.
     *
     * @param callable(TaxClassInterface, TaxClassInterface): int $callback
     * @return static
     */
    public function sort(callable $callback): static
    {
        $new = clone $this;
        uasort($new->classes, $callback);
        return $new;
    }

    /**
     * Returns all classes as arrays, indexed by their id, e.g. to store them or for json. createTaxClassesFromArray() of the TaxClassesFactory creates them again.
     *
     * @return array<int|string, array<string, mixed>>
     */
    public function toArray(): array
    {
        return array_map(fn (TaxClassInterface $class): array => $class->toArray(), $this->classes);
    }

    /**
     * Returns all classes as arrays for json.
     *
     * @return array<int|string, array<string, mixed>>
     */
    public function jsonSerialize(): array
    {
        return $this->toArray();
    }

    /**
     * Returns all classes indexed by id.
     *
     * @return array<int|string, TaxClassInterface>
     */
    public function all(): array
    {
        return $this->classes;
    }

    /**
     * Returns the number of classes.
     *
     * @return int
     */
    public function count(): int
    {
        return count($this->classes);
    }

    /**
     * Returns an iterator for the classes.
     *
     * @return Traversable<int|string, TaxClassInterface>
     */
    public function getIterator(): Traversable
    {
        return new ArrayIterator($this->classes);
    }
}