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
use DateTimeInterface;
use Throwable;
use Tobento\Service\Money\Exception\ExchangeRateCreateException;
use Tobento\Service\Money\Exception\InvalidArgumentException;
use Tobento\Service\Money\Exception\InvalidNumberException;
use Tobento\Service\Money\Number\NumberFactory;
use Tobento\Service\Money\Number\NumberFactoryInterface;
use Tobento\Service\Money\Number\NumberInterface;

/**
 * ExchangeRateFactory
 */
class ExchangeRateFactory implements ExchangeRateFactoryInterface
{
    /**
     * Create a new ExchangeRateFactory.
     *
     * @param NumberFactoryInterface $numberFactory
     */
    public function __construct(
        protected NumberFactoryInterface $numberFactory = new NumberFactory(),
    ) {}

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
    ): ExchangeRateInterface {
        try {
            return new ExchangeRate(
                from: $from,
                to: $to,
                rate: $this->numberFactory->createNumber($rate),
                date: $this->toDate($date),
            );
        } catch (ExchangeRateCreateException $e) {
            throw $e;
        } catch (InvalidArgumentException $e) {
            throw new ExchangeRateCreateException(message: $e->getMessage(), previous: $e);
        }
    }

    /**
     * Create a new ExchangeRate from an array such as stored with an order.
     * The rate may also be a float, e.g. decoded from the json of an api.
     *
     * @param array<string, mixed> $exchangeRate
     * @return ExchangeRateInterface
     * @throws ExchangeRateCreateException
     */
    public function createExchangeRateFromArray(array $exchangeRate): ExchangeRateInterface
    {
        try {
            $from = $exchangeRate['from'] ?? null;
            $to = $exchangeRate['to'] ?? null;
            $rate = $exchangeRate['rate'] ?? null;
            $date = $exchangeRate['date'] ?? null;

            if (!is_string($from) || !is_string($to)) {
                throw new InvalidArgumentException('Exchange rate requires from and to currency keys as strings');
            }

            // a float, e.g. decoded from the json of an api:
            if (is_float($rate)) {
                $rate = $this->numberFactory->createNumber($rate);
            }

            if (!$rate instanceof NumberInterface && !is_string($rate) && !is_int($rate)) {
                throw new InvalidNumberException($rate);
            }

            if ($date !== null && !$date instanceof DateTimeInterface && !is_string($date)) {
                throw new InvalidArgumentException('Exchange rate date must be a string or a date');
            }

            return $this->createExchangeRate(from: $from, to: $to, rate: $rate, date: $date);
        } catch (InvalidArgumentException $e) {
            // with the given data, e.g. to log which stored data is invalid:
            throw new ExchangeRateCreateException(data: $exchangeRate, message: $e->getMessage(), previous: $e);
        }
    }

    /**
     * Returns the date or null.
     *
     * @param null|DateTimeInterface|string $date
     * @return null|DateTimeImmutable
     */
    protected function toDate(null|DateTimeInterface|string $date): null|DateTimeImmutable
    {
        // an empty string is no date, not the current time as of new DateTimeImmutable(''):
        if ($date === null || $date === '') {
            return null;
        }

        if ($date instanceof DateTimeInterface) {
            return DateTimeImmutable::createFromInterface($date);
        }

        try {
            return new DateTimeImmutable($date);
        } catch (Throwable $e) {
            throw new InvalidArgumentException(sprintf('Invalid date [%s]', $date), 0, $e);
        }
    }
}