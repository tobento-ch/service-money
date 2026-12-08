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

namespace Tobento\Service\Money\Price;

use Tobento\Service\Money\Currency\ExchangeRateInterface;
use Tobento\Service\Money\Exception\PriceCreateException;
use Tobento\Service\Money\Number\NumberInterface;
use Tobento\Service\Money\Tax\TaxInterface;
use Tobento\Service\Money\Tax\TaxesInterface;
use DateTimeInterface;
use DateTimeZone;

/**
 * PriceFactoryInterface
 */
interface PriceFactoryInterface
{
    /**
     * Returns a new instance with the specified default currency key,
     * used if a price has no currency key.
     *
     * @param string $currencyKey
     * @return static
     * @throws \InvalidArgumentException If the currency key is empty.
     */
    public function withDefaultCurrencyKey(string $currencyKey): static;

    /**
     * Returns the default currency key.
     *
     * @return string
     */
    public function defaultCurrencyKey(): string;

    /**
     * Returns a new instance with the specified timezone used to parse date strings without offset.
     *
     * @param DateTimeZone $timezone
     * @return static
     */
    public function withTimezone(DateTimeZone $timezone): static;

    /**
     * Returns the timezone used to parse date strings without offset.
     *
     * @return DateTimeZone
     */
    public function timezone(): DateTimeZone;

    /**
     * Returns a new instance with the specified calculator.
     *
     * @param PriceCalculatorInterface $calculator
     * @return static
     */
    public function withCalculator(PriceCalculatorInterface $calculator): static;

    /**
     * Returns the calculator.
     *
     * @return PriceCalculatorInterface
     */
    public function calculator(): PriceCalculatorInterface;

    /**
     * Returns a new instance with the specified taxes used to resolve tax ids.
     *
     * @param TaxesInterface $taxes
     * @return static
     */
    public function withTaxes(TaxesInterface $taxes): static;

    /**
     * Returns the taxes.
     *
     * @return TaxesInterface
     */
    public function taxes(): TaxesInterface;

    /**
     * Returns a new instance with the specified usesGross set on created prices.
     *
     * @param bool $usesGross
     * @return static
     */
    public function withUsesGross(bool $usesGross): static;

    /**
     * Returns true if created prices use gross amounts, otherwise false.
     *
     * @return bool
     */
    public function usesGross(): bool;

    /**
     * Create a new Price. Missing net or gross amounts are calculated from the tax rate,
     * missing discount amounts from the percentage or from the other discount amount.
     *
     * @param null|NumberInterface|string|int|float $net
     * @param null|NumberInterface|string|int|float $gross
     * @param null|TaxInterface|int|string $tax A tax or a tax id resolved from the taxes, null or unknown ids for no tax (NullTax).
     * @param null|NumberInterface|string|int|float $discountNet
     * @param null|NumberInterface|string|int|float $discountGross
     * @param null|NumberInterface|string|int|float $percentage A discount in percent such as 20.
     * @param string $type
     * @param null|string $currencyKey Null for the default currency key.
     * @param null|string $countryKey
     * @param null|string $roleKey
     * @param int $quantity
     * @param null|DateTimeInterface|string $from
     * @param null|DateTimeInterface|string $to
     * @param bool $active
     * @param int $priority
     * @param array<array-key, mixed> $meta
     * @param null|ExchangeRateInterface $exchangeRate The exchange rate used if the amounts were converted from another currency.
     * @param null|PriceUnitInterface $unit The unit if the amounts are per unit (a unit price).
     * @return PriceInterface
     * @throws PriceCreateException
     */
    public function createPrice(
        null|NumberInterface|string|int|float $net = null,
        null|NumberInterface|string|int|float $gross = null,
        null|TaxInterface|int|string $tax = null,
        null|NumberInterface|string|int|float $discountNet = null,
        null|NumberInterface|string|int|float $discountGross = null,
        null|NumberInterface|string|int|float $percentage = null,
        string $type = 'regular',
        null|string $currencyKey = null,
        null|string $countryKey = null,
        null|string $roleKey = null,
        int $quantity = 1,
        null|DateTimeInterface|string $from = null,
        null|DateTimeInterface|string $to = null,
        bool $active = true,
        int $priority = 0,
        array $meta = [],
        null|ExchangeRateInterface $exchangeRate = null,
        null|PriceUnitInterface $unit = null,
    ): PriceInterface;

    /**
     * Create a new Price from an array such as stored product prices or order prices:
     *
     * [
     *     'type' => 'regular',
     *     'net' => '100.00',
     *     'gross' => '108.10',
     *     'percentage' => '20',
     *     'discount_net' => '80.00',
     *     'discount_gross' => '86.48',
     *     'tax_id' => 1, // resolved from the taxes if no 'tax' snapshot is given
     *     'tax' => ['id' => 1, 'rate' => '8.1', 'name' => 'MWST 8.1%'], // snapshot, used instead of the taxes
     *     'currency_key' => 'CHF', // default currency key if missing
     *     'exchange_rate' => ['from' => 'CHF', 'to' => 'EUR', 'rate' => '0.95', 'date' => '2026-10-19T08:00:00+02:00'],
     *     'unit' => ['size' => '168', 'per' => '1', 'label' => 'Rolle'], // unit prices only (type 'unit_price')
     *     'country_key' => 'CH',
     *     'role_key' => 'reseller',
     *     'quantity' => 1,
     *     'from' => '2026-12-01T00:00:00+01:00', // without offset parsed in timezone()
     *     'to' => '2026-12-24 23:59:59',
     *     'active' => true,
     *     'priority' => 0,
     *     'meta' => [],
     * ]
     *
     * A 'tax' snapshot without 'id' uses the 'tax_id', without 'name' an empty name.
     * Missing, null or empty string values are not set. A value of a wrong type throws, e.g. a currency key as int,
     * so broken stored data does not silently become another price. Dates may be DateTimeInterface objects too.
     *
     * @param array<string, mixed> $price
     * @return PriceInterface
     * @throws PriceCreateException
     */
    public function createPriceFromArray(array $price): PriceInterface;
}