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

use DateTimeInterface;
use Tobento\Service\Money\Exception\ExchangeRateCreateException;
use Tobento\Service\Money\Number\NumberInterface;

/**
 * ExchangeRateFactoryInterface
 */
interface ExchangeRateFactoryInterface
{
    /**
     * Create a new ExchangeRate.
     *
     * @param string $from
     * @param string $to
     * @param NumberInterface|string|int $rate
     * @param null|DateTimeInterface|string $date Null or an empty string for none.
     * @return ExchangeRateInterface
     * @throws ExchangeRateCreateException
     */
    public function createExchangeRate(
        string $from,
        string $to,
        NumberInterface|string|int $rate,
        null|DateTimeInterface|string $date = null,
    ): ExchangeRateInterface;

    /**
     * Create a new ExchangeRate from an array such as stored with an order:
     *
     * ['from' => 'CHF', 'to' => 'EUR', 'rate' => '0.95', 'date' => '2026-10-19T08:00:00+02:00']
     *
     * The rate may also be a float, e.g. decoded from the json of an api.
     *
     * @param array<string, mixed> $exchangeRate
     * @return ExchangeRateInterface
     * @throws ExchangeRateCreateException
     */
    public function createExchangeRateFromArray(array $exchangeRate): ExchangeRateInterface;
}