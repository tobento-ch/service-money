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
use Tobento\Service\Money\Exception\InvalidNumberException;
use Tobento\Service\Money\Exception\TaxRateCreateException;
use Tobento\Service\Money\Number\NumberFactory;
use Tobento\Service\Money\Number\NumberFactoryInterface;
use Tobento\Service\Money\Number\NumberInterface;

/**
 * TaxRateFactory
 */
class TaxRateFactory implements TaxRateFactoryInterface
{
    /**
     * Create a new TaxRateFactory.
     *
     * @param NumberFactoryInterface $numberFactory
     */
    public function __construct(
        protected NumberFactoryInterface $numberFactory = new NumberFactory(),
    ) {}

    /**
     * Create a new TaxRate.
     *
     * @param int|string $classId
     * @param NumberInterface|string|int|float $rate
     * @param null|string $countryKey
     * @param null|string $stateKey
     * @param null|string $postcode
     * @param int $priority
     * @param string $name
     * @param bool $active
     * @param string $key
     * @param bool $stack
     * @param bool $compound
     * @return TaxRateInterface
     * @throws TaxRateCreateException
     */
    public function createTaxRate(
        int|string $classId,
        NumberInterface|string|int|float $rate,
        null|string $countryKey = null,
        null|string $stateKey = null,
        null|string $postcode = null,
        int $priority = 0,
        string $name = '',
        bool $active = true,
        string $key = '',
        bool $stack = false,
        bool $compound = false,
    ): TaxRateInterface {
        try {
            return new TaxRate(
                classId: $classId,
                rate: $this->numberFactory->createNumber($rate),
                countryKey: $this->emptyToNull($countryKey),
                stateKey: $this->emptyToNull($stateKey),
                postcode: $this->emptyToNull($postcode),
                priority: $priority,
                name: $name,
                active: $active,
                key: $key,
                stack: $stack,
                compound: $compound,
            );
        } catch (TaxRateCreateException $e) {
            throw $e;
        } catch (InvalidArgumentException $e) {
            throw new TaxRateCreateException(message: $e->getMessage(), previous: $e);
        }
    }

    /**
     * Create a new TaxRate from an array such as stored tax rates.
     *
     * @param array<string, mixed> $rate
     * @return TaxRateInterface
     * @throws TaxRateCreateException
     */
    public function createTaxRateFromArray(array $rate): TaxRateInterface
    {
        try {
            // kept as given, '1' and 1 are the same id where the ids are compared:
            $classId = $rate['class_id'] ?? null;

            if ($classId === null) {
                throw new InvalidArgumentException('Tax rate requires a class_id');
            }

            if (!is_int($classId) && !is_string($classId)) {
                throw new InvalidArgumentException('Invalid class id value for [class_id]');
            }

            $value = $rate['rate'] ?? null;

            // not silently 0, the rate would make the prices tax-free:
            if ($value === null || (is_string($value) && trim($value) === '')) {
                throw new InvalidArgumentException('Tax rate requires a rate');
            }

            if (!$value instanceof NumberInterface && !is_string($value) && !is_int($value) && !is_float($value)) {
                throw new InvalidNumberException($value);
            }

            return $this->createTaxRate(
                classId: $classId,
                rate: $value,
                countryKey: $this->stringOrNull($rate, 'country_key'),
                stateKey: $this->stringOrNull($rate, 'state_key'),
                postcode: $this->stringOrNull($rate, 'postcode'),
                priority: $this->int($rate, 'priority', 0),
                name: $this->string($rate, 'name'),
                active: $this->bool($rate, 'active', true),
                key: $this->string($rate, 'key'),
                stack: $this->bool($rate, 'stack', false),
                compound: $this->bool($rate, 'compound', false),
            );
        } catch (InvalidArgumentException $e) {
            // with the given data, e.g. to log which stored data is invalid:
            throw new TaxRateCreateException(data: $rate, message: $e->getMessage(), previous: $e);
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

    /**
     * Returns null for empty strings.
     *
     * @param null|string $value
     * @return null|string
     */
    protected function emptyToNull(null|string $value): null|string
    {
        return $value === null || trim($value) === '' ? null : $value;
    }

    /**
     * Returns the string value or null if missing, an int as string, e.g. a postcode stored as int.
     *
     * @param array<string, mixed> $array
     * @param string $key
     * @return null|string
     */
    protected function stringOrNull(array $array, string $key): null|string
    {
        $value = $array[$key] ?? null;

        if ($value === null || is_string($value)) {
            return $value;
        }

        if (is_int($value)) {
            return (string)$value;
        }

        // not silently null, the rate would match all locations:
        throw new InvalidArgumentException(sprintf('Invalid string value for [%s]', $key));
    }
}