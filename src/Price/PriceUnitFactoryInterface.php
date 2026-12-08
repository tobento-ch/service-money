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

use Tobento\Service\Money\Exception\PriceUnitCreateException;
use Tobento\Service\Money\Number\NumberInterface;

/**
 * PriceUnitFactoryInterface
 */
interface PriceUnitFactoryInterface
{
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
    ): PriceUnitInterface;

    /**
     * Create a new PriceUnit from an array such as stored with the product prices or an order:
     *
     * ['size' => '168', 'per' => '1', 'label' => 'Rolle'] // per defaults to 1, label to ''
     *
     * @param array<string, mixed> $unit
     * @return PriceUnitInterface
     * @throws PriceUnitCreateException
     */
    public function createPriceUnitFromArray(array $unit): PriceUnitInterface;
}