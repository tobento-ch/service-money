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
use Tobento\Service\Money\Exception\ExchangeRateNotFoundException;
use Tobento\Service\Money\Exception\InvalidArgumentException;
use Tobento\Service\Money\Number\Number;
use Tobento\Service\Money\Number\NumberFactory;
use Tobento\Service\Money\Number\NumberInterface;

/**
 * Exchange rates relative to a base currency. Rates between two other currencies are cross rates.
 */
class ExchangeRates implements ExchangeRatesInterface
{
    /**
     * @var array<string, NumberInterface>
     */
    protected array $rates = [];

    /**
     * Create a new ExchangeRates.
     *
     * @param string $base The base currency key such as 'CHF'.
     * @param array<string, NumberInterface|string|int|float> $rates The rates relative to the base such as ['EUR' => '0.95'],
     *                                                    meaning 1 CHF = 0.95 EUR.
     * @param null|DateTimeImmutable $date The date the rates apply to, e.g. when they were updated.
     * @throws InvalidArgumentException
     */
    public function __construct(
        protected string $base,
        array $rates = [],
        protected null|DateTimeImmutable $date = null,
    ) {
        if (trim($base) === '') {
            throw new InvalidArgumentException('Base currency key must not be empty');
        }

        foreach ($rates as $currencyKey => $rate) {
            $this->rates[$currencyKey] = $this->ensureRate($rate);
        }
    }

    /**
     * Returns a new instance with the specified rate relative to the base currency added,
     * replacing the rate of the same currency.
     *
     * @param string $currencyKey
     * @param NumberInterface|string|int|float $rate
     * @return static
     * @throws InvalidArgumentException
     */
    public function withAddedRate(string $currencyKey, NumberInterface|string|int|float $rate): static
    {
        $new = clone $this;
        $new->rates[$currencyKey] = $this->ensureRate($rate);
        return $new;
    }

    /**
     * Returns a new instance with the specified date the rates apply to.
     *
     * @param null|DateTimeImmutable $date
     * @return static
     */
    public function withDate(null|DateTimeImmutable $date): static
    {
        $new = clone $this;
        $new->date = $date;
        return $new;
    }

    /**
     * Returns the date the rates apply to or null if unknown.
     *
     * @return null|DateTimeImmutable
     */
    public function date(): null|DateTimeImmutable
    {
        return $this->date;
    }

    /**
     * Returns the base currency key.
     *
     * @return string
     */
    public function base(): string
    {
        return $this->base;
    }

    /**
     * Returns all rates relative to the base currency.
     *
     * @return array<string, NumberInterface>
     */
    public function all(): array
    {
        return $this->rates;
    }

    /**
     * Returns true if a rate from the currency to the currency exists, otherwise false.
     * Always true for the same currency, its rate is 1.
     *
     * @param string $from The currency key such as 'CHF'.
     * @param string $to The currency key such as 'EUR'.
     * @return bool
     */
    public function has(string $from, string $to): bool
    {
        // the same currency always has the rate 1, as rate() returns:
        if ($from === $to) {
            return true;
        }

        return $this->baseRate($from) !== null && $this->baseRate($to) !== null;
    }

    /**
     * Returns the exchange rate from the currency to the currency.
     *
     * @param string $from The currency key such as 'CHF'.
     * @param string $to The currency key such as 'EUR'.
     * @return ExchangeRateInterface
     * @throws ExchangeRateNotFoundException
     */
    public function rate(string $from, string $to): ExchangeRateInterface
    {
        if ($from === $to) {
            return new ExchangeRate(from: $from, to: $to, rate: new Number('1'), date: $this->date);
        }

        $fromRate = $this->baseRate($from);
        $toRate = $this->baseRate($to);

        if ($fromRate === null || $toRate === null) {
            throw new ExchangeRateNotFoundException($from, $to);
        }

        return new ExchangeRate(
            from: $from,
            to: $to,
            rate: $from === $this->base ? $toRate : $toRate->divide($fromRate),
            date: $this->date,
        );
    }

    /**
     * Returns the rate relative to the base currency or null if none.
     *
     * @param string $currencyKey
     * @return null|NumberInterface
     */
    protected function baseRate(string $currencyKey): null|NumberInterface
    {
        if ($currencyKey === $this->base) {
            return new Number('1');
        }

        return $this->rates[$currencyKey] ?? null;
    }

    /**
     * Returns the rate if valid.
     *
     * @param mixed $rate A number, string, int or float, e.g. a float decoded from the json of an api.
     * @return NumberInterface
     */
    protected function ensureRate(mixed $rate): NumberInterface
    {
        if (
            !$rate instanceof NumberInterface
            && !is_string($rate)
            && !is_int($rate)
            && !is_float($rate)
        ) {
            throw new InvalidArgumentException(sprintf('Invalid exchange rate of type [%s]', get_debug_type($rate)));
        }

        $rate = new NumberFactory()->createNumber($rate);

        if (!$rate->isPositive()) {
            throw new InvalidArgumentException(sprintf('Exchange rate [%s] must be greater than zero', $rate->value()));
        }

        return $rate;
    }
}