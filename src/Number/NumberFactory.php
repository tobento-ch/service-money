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
use Tobento\Service\Money\Exception\InvalidNumberException;
use Tobento\Service\Money\Exception\NumberCreateException;

/**
 * NumberFactory
 */
class NumberFactory implements NumberFactoryInterface
{
    /**
     * Create a new Number.
     *
     * @param NumberInterface|Stringable|string|int|float $num
     * @return NumberInterface
     * @throws NumberCreateException
     */
    public function createNumber(NumberInterface|Stringable|string|int|float $num): NumberInterface
    {
        try {
            if ($num instanceof NumberInterface) {
                return $num;
            }

            if (is_float($num)) {
                return new Number($this->floatToString($num));
            }

            return new Number((string)$num);
        } catch (InvalidNumberException $e) {
            throw new NumberCreateException(message: $e->getMessage(), previous: $e);
        }
    }

    /**
     * Create a new Number from minor units such as cents, e.g. 10810 with 2 decimals to '108.10'.
     *
     * @param int $amount
     * @param int $decimals The decimals of the currency such as 2 for CHF, 0 for JPY.
     * @return NumberInterface
     * @throws NumberCreateException
     */
    public function createNumberFromMinorUnits(int $amount, int $decimals): NumberInterface
    {
        if ($decimals < 0) {
            throw new NumberCreateException(message: 'Decimals must be zero or greater');
        }

        // one minor unit, e.g. 0.01 for 2 decimals:
        $minorUnit = $decimals === 0 ? '1' : '0.'.str_repeat('0', $decimals - 1).'1';

        return $this->createNumber(num: $amount)->multiply(num: $minorUnit);
    }

    /**
     * Returns the float as decimal string using the shortest representation, e.g. 0.1 to '0.1'.
     *
     * @param float $num
     * @return string
     */
    protected function floatToString(float $num): string
    {
        if (!is_finite($num)) {
            throw new InvalidNumberException($num);
        }

        $string = (string)$num;

        if (stripos($string, 'e') === false) {
            return $string;
        }

        // exponent notation such as 1.0E-5:
        $string = rtrim(sprintf('%.20F', $num), '0');

        return rtrim($string, '.');
    }
}