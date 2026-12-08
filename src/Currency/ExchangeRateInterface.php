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

namespace Tobento\Service\Money\Currency;

use DateTimeImmutable;
use Tobento\Service\Money\Number\NumberInterface;
use JsonSerializable;

/**
 * An exchange rate from one currency to another, e.g. to store with an order.
 */
interface ExchangeRateInterface extends JsonSerializable
{
    /**
     * Returns the currency key converted from such as 'CHF'.
     *
     * @return string
     */
    public function from(): string;

    /**
     * Returns the currency key converted to such as 'EUR'.
     *
     * @return string
     */
    public function to(): string;

    /**
     * Returns the rate to multiply an amount in the from currency with to get the amount in the to currency.
     *
     * @return NumberInterface
     */
    public function rate(): NumberInterface;

    /**
     * Returns the date the rate applies to or null if unknown.
     *
     * @return null|DateTimeImmutable
     */
    public function date(): null|DateTimeImmutable;

    /**
     * Returns the inverse exchange rate, e.g. EUR to CHF with 1 / rate.
     *
     * @return static
     */
    public function inverse(): static;

    /**
     * Returns the exchange rate as array, e.g. to store with an order.
     *
     * @return array{from: string, to: string, rate: string, date: null|string}
     */
    public function toArray(): array;
}