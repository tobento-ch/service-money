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

namespace Tobento\Service\Money\Number;

use Stringable;
use Tobento\Service\Money\Exception\NumberCreateException;

/**
 * NumberFactoryInterface
 */
interface NumberFactoryInterface
{
    /**
     * Create a new Number.
     *
     * @param NumberInterface|Stringable|string|int|float $num
     * @return NumberInterface
     * @throws NumberCreateException
     */
    public function createNumber(NumberInterface|Stringable|string|int|float $num): NumberInterface;

    /**
     * Create a new Number from minor units such as cents, e.g. 10810 with 2 decimals to '108.10'.
     *
     * @param int $amount
     * @param int $decimals The decimals of the currency such as 2 for CHF, 0 for JPY.
     * @return NumberInterface
     * @throws NumberCreateException
     */
    public function createNumberFromMinorUnits(int $amount, int $decimals): NumberInterface;
}