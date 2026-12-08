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
use Tobento\Service\Money\Exception\InvalidArgumentException;
use Tobento\Service\Money\Number\Number;
use Tobento\Service\Money\Number\NumberInterface;

/**
 * An exchange rate from one currency to another, e.g. to store with an order.
 */
class ExchangeRate implements ExchangeRateInterface
{
    /**
     * The date format used for toArray().
     */
    public const DATE_FORMAT = DateTimeImmutable::ATOM;

    /**
     * Create a new ExchangeRate.
     *
     * @param string $from The currency key such as 'CHF'.
     * @param string $to The currency key such as 'EUR'.
     * @param NumberInterface $rate 1 from = rate to, e.g. 1 CHF = 0.95 EUR.
     * @param null|DateTimeImmutable $date The date the rate applies to, null if unknown.
     * @throws InvalidArgumentException
     */
    public function __construct(
        protected string $from,
        protected string $to,
        protected NumberInterface $rate,
        protected null|DateTimeImmutable $date = null,
    ) {
        if (trim($from) === '' || trim($to) === '') {
            throw new InvalidArgumentException('Exchange rate currency keys must not be empty');
        }

        if (!$rate->isPositive()) {
            throw new InvalidArgumentException(sprintf('Exchange rate [%s] must be greater than zero', $rate->value()));
        }
    }

    /**
     * Returns the currency key converted from such as 'CHF'.
     *
     * @return string
     */
    public function from(): string
    {
        return $this->from;
    }

    /**
     * Returns the currency key converted to such as 'EUR'.
     *
     * @return string
     */
    public function to(): string
    {
        return $this->to;
    }

    /**
     * Returns the rate to multiply an amount in the from currency with to get the amount in the to currency.
     *
     * @return NumberInterface
     */
    public function rate(): NumberInterface
    {
        return $this->rate;
    }

    /**
     * Returns the date the rate applies to or null if unknown.
     *
     * @return null|DateTimeImmutable
     */
    public function date(): null|DateTimeImmutable
    {
        return $this->date;
    }

    /**
     * Returns the inverse exchange rate, e.g. EUR to CHF with 1 / rate.
     *
     * @return static
     */
    public function inverse(): static
    {
        $new = clone $this;
        $new->from = $this->to();
        $new->to = $this->from();
        $new->rate = new Number('1')->divide($this->rate());
        return $new;
    }

    /**
     * Returns the exchange rate as array, e.g. to store with an order.
     *
     * @return array{from: string, to: string, rate: string, date: null|string}
     */
    public function toArray(): array
    {
        return [
            'from' => $this->from(),
            'to' => $this->to(),
            'rate' => $this->rate()->value(),
            'date' => $this->date()?->format(static::DATE_FORMAT),
        ];
    }

    /**
     * Returns the exchange rate as array for json.
     *
     * @return array{from: string, to: string, rate: string, date: null|string}
     */
    public function jsonSerialize(): array
    {
        return $this->toArray();
    }
}