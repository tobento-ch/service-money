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
use Tobento\Service\Money\Exception\TaxCreateException;
use Tobento\Service\Money\Number\NumberFactory;
use Tobento\Service\Money\Number\NumberFactoryInterface;
use Tobento\Service\Money\Number\NumberInterface;

/**
 * Creates taxes: a tax, a tax made of taxes (a CombinedTax) and taxes from stored snapshots.
 */
class TaxFactory implements TaxFactoryInterface
{
    /**
     * Create a new TaxFactory.
     *
     * @param NumberFactoryInterface $numberFactory
     */
    public function __construct(
        protected NumberFactoryInterface $numberFactory = new NumberFactory(),
    ) {}

    /**
     * Create a new tax.
     *
     * @param int|string $id
     * @param NumberInterface|string|int $rate The rate in percent such as 8.1.
     * @param string $name
     * @return TaxInterface
     * @throws TaxCreateException
     */
    public function createTax(int|string $id, NumberInterface|string|int $rate, string $name = ''): TaxInterface
    {
        try {
            return new Tax(id: $id, rate: $this->numberFactory->createNumber($rate), name: $name);
        } catch (TaxCreateException $e) {
            throw $e;
        } catch (InvalidArgumentException $e) {
            throw new TaxCreateException(message: $e->getMessage(), previous: $e);
        }
    }

    /**
     * Create a new tax made of the specified taxes, in order, e.g. GST + PST.
     *
     * @param int|string $id
     * @param TaxesInterface $taxes The taxes in order, at least one.
     * @param array<int, int|string> $compound The ids of the taxes calculated on the net plus the previous taxes.
     * @param null|string $name Null for the tax names joined.
     * @return TaxInterface
     * @throws TaxCreateException
     */
    public function createTaxFromTaxes(
        int|string $id,
        TaxesInterface $taxes,
        array $compound = [],
        null|string $name = null,
    ): TaxInterface {
        try {
            return new CombinedTax($id, ...array_values($taxes->all()))
                ->withCompound(...$compound)
                ->withName($name);
        } catch (TaxCreateException $e) {
            throw $e;
        } catch (InvalidArgumentException $e) {
            throw new TaxCreateException(message: $e->getMessage(), previous: $e);
        }
    }

    /**
     * Create a new tax from an array such as a stored tax snapshot (TaxInterface::toArray()).
     * Without an id, with the id 0, or a tax without a rate, it is no tax (NullTax).
     * The type 'mixed' is the tax of a sum with different taxes (MixedTax).
     *
     * @param array<array-key, mixed> $tax
     * @return TaxInterface
     * @throws TaxCreateException
     */
    public function createTaxFromArray(array $tax): TaxInterface
    {
        try {
            $type = $this->arrayString($tax, 'type') ?? 'tax';

            if ($type === 'mixed') {
                return new MixedTax();
            }

            $id = $this->arrayValue($tax, 'id');

            if ($id === null || $id === 0 || $id === '0') {
                return new NullTax();
            }

            // not silently no tax, the price would be without tax:
            if (!is_int($id) && !is_string($id)) {
                throw new InvalidArgumentException('Invalid tax id value for [id]');
            }

            return match ($type) {
                'tax' => $this->createSingleTaxFromArray($id, $tax),
                'combined' => $this->createCombinedTaxFromArray($id, $tax),
                default => throw new InvalidArgumentException(sprintf('Invalid tax type [%s]', $type)),
            };
        } catch (InvalidArgumentException $e) {
            // with the given data, e.g. to log which stored data is invalid:
            throw new TaxCreateException(data: $tax, message: $e->getMessage(), previous: $e);
        }
    }

    /**
     * Create a tax (type 'tax') from an array, NullTax without a rate.
     *
     * @param int|string $id
     * @param array<array-key, mixed> $tax
     * @return TaxInterface
     */
    protected function createSingleTaxFromArray(int|string $id, array $tax): TaxInterface
    {
        $rate = $this->arrayNumber($tax, 'rate');

        if ($rate === null) {
            return new NullTax();
        }

        return $this->createTax(id: $id, rate: $rate, name: $this->arrayString($tax, 'name') ?? '');
    }

    /**
     * Create a tax made of taxes (type 'combined') from an array with its taxes;
     * the rate is calculated from the taxes, a stored rate is not used.
     *
     * @param int|string $id
     * @param array<array-key, mixed> $tax
     * @return TaxInterface
     */
    protected function createCombinedTaxFromArray(int|string $id, array $tax): TaxInterface
    {
        if (!is_array($tax['taxes'] ?? null)) {
            throw new InvalidArgumentException('Combined tax requires taxes');
        }

        $taxes = [];
        $compound = [];

        foreach ($tax['taxes'] as $single) {
            $singleId = is_array($single) ? $this->arrayValue($single, 'id') : null;
            $rate = is_array($single) ? $this->arrayNumber($single, 'rate') : null;

            if ((!is_int($singleId) && !is_string($singleId)) || $rate === null) {
                throw new InvalidArgumentException('Combined tax requires an id and a rate per tax');
            }

            // checked here, as Taxes would replace a tax with the same id:
            if (isset($taxes[$singleId])) {
                throw new InvalidArgumentException(sprintf('Combined tax ids must be unique, [%s] given twice', $singleId));
            }

            $taxes[$singleId] = $this->createTax(id: $singleId, rate: $rate, name: $this->arrayString($single, 'name') ?? '');

            if ($this->arrayBool($single, 'compound') === true) {
                $compound[] = $singleId;
            }
        }

        return $this->createTaxFromTaxes(
            id: $id,
            taxes: new Taxes(...array_values($taxes)),
            compound: $compound,
            name: $this->arrayString($tax, 'name'),
        );
    }

    /**
     * Returns the value of the key, null if not set or an empty string.
     *
     * @param array<array-key, mixed> $array
     * @param string $key
     * @return mixed
     */
    protected function arrayValue(array $array, string $key): mixed
    {
        $value = $array[$key] ?? null;

        if (is_string($value)) {
            $value = trim($value);
            return $value === '' ? null : $value;
        }

        return $value;
    }

    /**
     * Returns the string value of the key or null if not set.
     *
     * @param array<array-key, mixed> $array
     * @param string $key
     * @return null|string
     */
    protected function arrayString(array $array, string $key): null|string
    {
        $value = $this->arrayValue($array, $key);

        if ($value === null || is_string($value)) {
            return $value;
        }

        throw new InvalidArgumentException(sprintf('Invalid string value for [%s]', $key));
    }

    /**
     * Returns the bool value of the key or null.
     *
     * @param array<array-key, mixed> $array
     * @param string $key
     * @return null|bool
     */
    protected function arrayBool(array $array, string $key): null|bool
    {
        $value = $this->arrayValue($array, $key);

        return match (true) {
            $value === null => null,
            is_bool($value) => $value,
            $value === 1, $value === '1' => true,
            $value === 0, $value === '0' => false,
            default => throw new InvalidArgumentException(sprintf('Invalid boolean value for [%s]', $key)),
        };
    }

    /**
     * Returns the number value of the key or null.
     *
     * @param array<array-key, mixed> $array
     * @param string $key
     * @return null|NumberInterface|string|int
     */
    protected function arrayNumber(array $array, string $key): null|NumberInterface|string|int
    {
        $value = $this->arrayValue($array, $key);

        if ($value === null || $value instanceof NumberInterface || is_string($value) || is_int($value)) {
            return $value;
        }

        if (is_float($value)) {
            return $this->numberFactory->createNumber($value);
        }

        throw new InvalidNumberException($value);
    }
}