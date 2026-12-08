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
use Tobento\Service\Money\Number\NumberInterface;

/**
 * CurrencyConverter
 */
class CurrencyConverter implements CurrencyConverterInterface
{
    /**
     * Create a new CurrencyConverter.
     *
     * @param ExchangeRatesInterface $rates
     */
    public function __construct(
        protected ExchangeRatesInterface $rates,
    ) {}

    /**
     * Returns the exchange rates.
     *
     * @return ExchangeRatesInterface
     */
    public function rates(): ExchangeRatesInterface
    {
        return $this->rates;
    }

    /**
     * Returns true if the converter can convert from the currency to the currency, otherwise false.
     *
     * @param string $from
     * @param string $to
     * @return bool
     */
    public function canConvert(string $from, string $to): bool
    {
        return $from === $to || $this->rates->has($from, $to);
    }

    /**
     * Returns the converted amount (unrounded).
     *
     * @param NumberInterface $amount
     * @param string $from The currency key such as 'CHF'.
     * @param string $to The currency key such as 'EUR'.
     * @return NumberInterface
     * @throws ExchangeRateNotFoundException
     */
    public function convert(NumberInterface $amount, string $from, string $to): NumberInterface
    {
        if ($from === $to) {
            return $amount;
        }

        return $amount->multiply($this->rates->rate($from, $to)->rate());
    }

    /**
     * Returns the exchange rate from the currency to the currency,
     * e.g. to convert several amounts with the same rate and store it with an order.
     *
     * @param string $from The currency key such as 'CHF'.
     * @param string $to The currency key such as 'EUR'.
     * @return ExchangeRateInterface
     * @throws ExchangeRateNotFoundException
     */
    public function rate(string $from, string $to): ExchangeRateInterface
    {
        return $this->rates->rate($from, $to);
    }
}