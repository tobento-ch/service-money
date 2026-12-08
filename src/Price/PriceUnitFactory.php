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

use Tobento\Service\Money\Exception\InvalidArgumentException;
use Tobento\Service\Money\Exception\InvalidNumberException;
use Tobento\Service\Money\Exception\PriceUnitCreateException;
use Tobento\Service\Money\Number\NumberFactory;
use Tobento\Service\Money\Number\NumberFactoryInterface;
use Tobento\Service\Money\Number\NumberInterface;

/**
 * PriceUnitFactory
 */
class PriceUnitFactory implements PriceUnitFactoryInterface
{
    /**
     * Create a new PriceUnitFactory.
     *
     * @param NumberFactoryInterface $numberFactory
     */
    public function __construct(
        protected NumberFactoryInterface $numberFactory = new NumberFactory(),
    ) {}

    /**
     * Create a new PriceUnit.
     *
     * @param NumberInterface|string|int $size How much of the measured unit is in one sales unit, e.g. 168.
     * @param NumberInterface|string|int $per Per how much the unit price is shown, e.g. 1 or 100.
     * @param string $label The label of the measured unit such as 'Rolle' or 'g'.
     * @return PriceUnitInterface
     * @throws PriceUnitCreateException
     */
    public function createPriceUnit(
        NumberInterface|string|int $size,
        NumberInterface|string|int $per = 1,
        string $label = '',
    ): PriceUnitInterface {
        try {
            return new PriceUnit(
                size: $this->numberFactory->createNumber($size),
                per: $this->numberFactory->createNumber($per),
                label: $label,
            );
        } catch (PriceUnitCreateException $e) {
            throw $e;
        } catch (InvalidArgumentException $e) {
            throw new PriceUnitCreateException(message: $e->getMessage(), previous: $e);
        }
    }

    /**
     * Create a new PriceUnit from an array such as stored with the product prices or an order.
     *
     * @param array<string, mixed> $unit
     * @return PriceUnitInterface
     * @throws PriceUnitCreateException
     */
    public function createPriceUnitFromArray(array $unit): PriceUnitInterface
    {
        try {
            $size = $unit['size'] ?? null;
            $per = $unit['per'] ?? null;
            $label = $unit['label'] ?? '';

            if (!$size instanceof NumberInterface && !is_string($size) && !is_int($size)) {
                throw new InvalidNumberException($size);
            }

            if (is_string($per) && trim($per) === '') {
                $per = null;
            }

            if ($per !== null && !$per instanceof NumberInterface && !is_string($per) && !is_int($per)) {
                throw new InvalidNumberException($per);
            }

            if (!is_string($label)) {
                throw new InvalidArgumentException('Price unit label must be a string');
            }

            return $this->createPriceUnit(size: $size, per: $per ?? 1, label: $label);
        } catch (InvalidArgumentException $e) {
            // with the given data, e.g. to log which stored data is invalid:
            throw new PriceUnitCreateException(data: $unit, message: $e->getMessage(), previous: $e);
        }
    }
}