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

use Tobento\Service\Money\Exception\InvalidArgumentException;

/**
 * TaxClass
 */
class TaxClass implements TaxClassInterface
{
    /**
     * Create a new TaxClass.
     *
     * @param int|string $id Must not be empty or 0, as 0 means no tax (NullTax).
     * @param string $key Such as 'normal'.
     * @param string $name Such as 'Normal'.
     * @param bool $active
     * @param int $priority
     * @throws InvalidArgumentException If the id is empty or 0.
     */
    public function __construct(
        protected int|string $id,
        protected string $key = '',
        protected string $name = '',
        protected bool $active = true,
        protected int $priority = 0,
    ) {
        if ($id === 0 || (is_string($id) && (trim($id) === '' || $id === '0'))) {
            throw new InvalidArgumentException('Tax class id must not be empty or 0');
        }
    }

    /**
     * Returns the id, used as 'tax_id' on prices and 'class_id' on tax rates.
     *
     * @return int|string
     */
    public function id(): int|string
    {
        return $this->id;
    }

    /**
     * Returns the key such as 'normal'.
     *
     * @return string
     */
    public function key(): string
    {
        return $this->key;
    }

    /**
     * Returns the name such as 'Normal', used as tax name if the rate has none.
     *
     * @return string
     */
    public function name(): string
    {
        return $this->name;
    }

    /**
     * Returns true if the class is active, otherwise false. Rates of inactive classes are not used.
     *
     * @return bool
     */
    public function active(): bool
    {
        return $this->active;
    }

    /**
     * Returns the priority, e.g. for the order in a select.
     *
     * @return int
     */
    public function priority(): int
    {
        return $this->priority;
    }

    /**
     * Returns the object as array.
     *
     * @return array{id: int|string, key: string, name: string, active: bool, priority: int}
     */
    public function toArray(): array
    {
        return [
            'id' => $this->id(),
            'key' => $this->key(),
            'name' => $this->name(),
            'active' => $this->active(),
            'priority' => $this->priority(),
        ];
    }

    /**
     * Returns the tax class as array for json.
     *
     * @return array{id: int|string, key: string, name: string, active: bool, priority: int}
     */
    public function jsonSerialize(): array
    {
        return $this->toArray();
    }
}