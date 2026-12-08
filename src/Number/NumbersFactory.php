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
use Tobento\Service\Money\Exception\InvalidArgumentException;
use Tobento\Service\Money\Exception\InvalidNumberException;
use Tobento\Service\Money\Exception\NumberCreateException;

/**
 * NumbersFactory
 */
class NumbersFactory implements NumbersFactoryInterface
{
    /**
     * Create a new NumbersFactory.
     *
     * @param NumberFactoryInterface $numberFactory
     */
    public function __construct(
        protected NumberFactoryInterface $numberFactory = new NumberFactory(),
    ) {}

    /**
     * Returns the number factory.
     *
     * @return NumberFactoryInterface
     */
    public function numberFactory(): NumberFactoryInterface
    {
        return $this->numberFactory;
    }

    /**
     * Create a new Numbers.
     *
     * @param NumberInterface|Stringable|string|int|float ...$numbers
     * @return NumbersInterface
     * @throws NumberCreateException
     */
    public function createNumbers(NumberInterface|Stringable|string|int|float ...$numbers): NumbersInterface
    {
        $created = [];

        foreach ($numbers as $number) {
            $created[] = $this->numberFactory()->createNumber($number);
        }

        return new Numbers(...$created);
    }

    /**
     * Create a new Numbers from an array such as stored data.
     *
     * @param array<array-key, mixed> $numbers
     * @return NumbersInterface
     * @throws NumberCreateException
     */
    public function createNumbersFromArray(array $numbers): NumbersInterface
    {
        try {
            $created = [];

            foreach ($numbers as $number) {
                if (!$number instanceof NumberInterface
                    && !$number instanceof Stringable
                    && !is_string($number)
                    && !is_int($number)
                    && !is_float($number)
                ) {
                    throw new InvalidNumberException($number);
                }

                $created[] = $this->numberFactory()->createNumber($number);
            }

            return new Numbers(...$created);
        } catch (InvalidArgumentException $e) {
            // with the given data, e.g. to log which stored data is invalid:
            throw new NumberCreateException(data: $numbers, message: $e->getMessage(), previous: $e);
        }
    }
}