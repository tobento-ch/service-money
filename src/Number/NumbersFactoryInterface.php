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
 * NumbersFactoryInterface
 */
interface NumbersFactoryInterface
{
    /**
     * Returns the number factory.
     *
     * @return NumberFactoryInterface
     */
    public function numberFactory(): NumberFactoryInterface;

    /**
     * Create a new Numbers.
     *
     * @param NumberInterface|Stringable|string|int|float ...$numbers
     * @return NumbersInterface
     * @throws NumberCreateException
     */
    public function createNumbers(NumberInterface|Stringable|string|int|float ...$numbers): NumbersInterface;

    /**
     * Create a new Numbers from an array such as stored data.
     *
     * @param array<array-key, mixed> $numbers
     * @return NumbersInterface
     * @throws NumberCreateException
     */
    public function createNumbersFromArray(array $numbers): NumbersInterface;
}