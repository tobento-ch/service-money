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

use Tobento\Service\Money\Exception\ExchangeRateNotFoundException;
use Tobento\Service\Money\Number\Number;

/**
 * Combines several exchange rate sources, e.g. manual rates first, then live rates, then a fallback.
 * The first source that has the rate wins. Rates are not combined across sources:
 * a cross rate such as CHF to USD comes only from a source that has both currencies.
 */
class CompositeExchangeRates implements ExchangeRatesInterface
{
    /**
     * @var array<int, ExchangeRatesInterface>
     */
    protected array $rates = [];

    /**
     * Create a new CompositeExchangeRates.
     *
     * @param ExchangeRatesInterface ...$rates In order of priority, the first has the highest.
     */
    public function __construct(ExchangeRatesInterface ...$rates)
    {
        $this->rates = array_values($rates);
    }

    /**
     * Returns a new instance with the specified sources replacing all sources, in order of priority.
     *
     * @param ExchangeRatesInterface ...$rates
     * @return static
     */
    public function withRates(ExchangeRatesInterface ...$rates): static
    {
        $new = clone $this;
        $new->rates = array_values($rates);
        return $new;
    }

    /**
     * Returns a new instance with the specified sources added with the lowest priority.
     *
     * @param ExchangeRatesInterface ...$rates
     * @return static
     */
    public function withAddedRates(ExchangeRatesInterface ...$rates): static
    {
        $new = clone $this;

        foreach ($rates as $source) {
            $new->rates[] = $source;
        }

        return $new;
    }

    /**
     * Returns a new instance without the specified sources (the same instances).
     *
     * @param ExchangeRatesInterface ...$rates
     * @return static
     */
    public function withoutRates(ExchangeRatesInterface ...$rates): static
    {
        $new = clone $this;
        $new->rates = array_values(array_filter(
            $this->rates,
            fn (ExchangeRatesInterface $source): bool => !in_array($source, $rates, true)
        ));
        return $new;
    }

    /**
     * Returns all sources in order of priority.
     *
     * @return array<int, ExchangeRatesInterface>
     */
    public function all(): array
    {
        return $this->rates;
    }

    /**
     * Returns true if any source has a rate from the currency to the currency, otherwise false.
     * Always true for the same currency, its rate is 1.
     *
     * @param string $from The currency key such as 'CHF'.
     * @param string $to The currency key such as 'EUR'.
     * @return bool
     */
    public function has(string $from, string $to): bool
    {
        // the same currency always has the rate 1:
        if ($from === $to) {
            return true;
        }

        return $this->source($from, $to) !== null;
    }

    /**
     * Returns the exchange rate of the first source that has it.
     * For the same currency without a source, the rate 1 without a date.
     *
     * @param string $from The currency key such as 'CHF'.
     * @param string $to The currency key such as 'EUR'.
     * @return ExchangeRateInterface
     * @throws ExchangeRateNotFoundException
     */
    public function rate(string $from, string $to): ExchangeRateInterface
    {
        $source = $this->source($from, $to);

        if ($source !== null) {
            return $source->rate($from, $to);
        }

        // the same currency without a source, e.g. no rates set:
        if ($from === $to) {
            return new ExchangeRate(from: $from, to: $to, rate: new Number('1'));
        }

        throw new ExchangeRateNotFoundException($from, $to);
    }

    /**
     * Returns the first source that has the rate or null if none.
     *
     * @param string $from
     * @param string $to
     * @return null|ExchangeRatesInterface
     */
    protected function source(string $from, string $to): null|ExchangeRatesInterface
    {
        foreach ($this->rates as $source) {
            if ($source->has($from, $to)) {
                return $source;
            }
        }

        return null;
    }
}