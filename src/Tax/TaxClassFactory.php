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
use Tobento\Service\Money\Exception\TaxClassCreateException;

/**
 * TaxClassFactory
 */
class TaxClassFactory implements TaxClassFactoryInterface
{
    /**
     * Create a new TaxClass.
     *
     * @param int|string $id
     * @param string $key
     * @param string $name
     * @param bool $active
     * @param int $priority
     * @return TaxClassInterface
     * @throws TaxClassCreateException
     */
    public function createTaxClass(
        int|string $id,
        string $key = '',
        string $name = '',
        bool $active = true,
        int $priority = 0,
    ): TaxClassInterface {
        try {
            return new TaxClass(id: $id, key: $key, name: $name, active: $active, priority: $priority);
        } catch (TaxClassCreateException $e) {
            throw $e;
        } catch (InvalidArgumentException $e) {
            throw new TaxClassCreateException(message: $e->getMessage(), previous: $e);
        }
    }

    /**
     * Create a new TaxClass from an array such as stored tax classes.
     *
     * @param array<string, mixed> $class
     * @return TaxClassInterface
     * @throws TaxClassCreateException
     */
    public function createTaxClassFromArray(array $class): TaxClassInterface
    {
        try {
            // kept as given, '1' and 1 are the same id where the ids are compared:
            $id = $class['id'] ?? null;

            if (!is_int($id) && !is_string($id)) {
                throw new InvalidArgumentException('Tax class requires an id');
            }

            return $this->createTaxClass(
                id: $id,
                key: $this->string($class, 'key'),
                name: $this->string($class, 'name'),
                active: $this->bool($class, 'active', true),
                priority: $this->int($class, 'priority', 0),
            );
        } catch (InvalidArgumentException $e) {
            // with the given data, e.g. to log which stored data is invalid:
            throw new TaxClassCreateException(data: $class, message: $e->getMessage(), previous: $e);
        }
    }

    /**
     * Returns the string value, an empty string if missing or null.
     *
     * @param array<string, mixed> $array
     * @param string $key
     * @return string
     */
    protected function string(array $array, string $key): string
    {
        $value = $array[$key] ?? null;

        if ($value === null) {
            return '';
        }

        if (is_string($value)) {
            return $value;
        }

        throw new InvalidArgumentException(sprintf('Invalid string value for [%s]', $key));
    }

    /**
     * Returns the value as bool, accepting bool, 0/1 and '0'/'1'.
     *
     * @param array<string, mixed> $array
     * @param string $key
     * @param bool $default
     * @return bool
     */
    protected function bool(array $array, string $key, bool $default): bool
    {
        $value = $array[$key] ?? null;

        return match (true) {
            $value === null => $default,
            is_bool($value) => $value,
            $value === 1, $value === '1' => true,
            $value === 0, $value === '0' => false,
            default => throw new InvalidArgumentException(sprintf('Invalid boolean value for [%s]', $key)),
        };
    }

    /**
     * Returns the value as int, accepting int and integer strings.
     *
     * @param array<string, mixed> $array
     * @param string $key
     * @param int $default
     * @return int
     */
    protected function int(array $array, string $key, int $default): int
    {
        $value = $array[$key] ?? null;

        if ($value === null) {
            return $default;
        }

        if (is_int($value)) {
            return $value;
        }

        if (is_string($value) && preg_match('/^[+-]?\d+$/', $value)) {
            return intval($value);
        }

        throw new InvalidArgumentException(sprintf('Invalid integer value for [%s]', $key));
    }
}