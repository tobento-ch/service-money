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
use Tobento\Service\Money\Exception\InvalidArgumentException;
use Tobento\Service\Money\Number\NumberInterface;
use Tobento\Service\Money\Tax\TaxInterface;
use DateTimeImmutable;
use JsonSerializable;

/**
 * Immutable price with regular and discount amounts, both net and gross.
 *
 * Use the PriceFactory to create prices as it calculates missing net, gross and discount amounts.
 */
interface PriceInterface extends JsonSerializable
{
    /**
     * Returns the regular gross amount.
     *
     * @return NumberInterface
     */
    public function gross(): NumberInterface;

    /**
     * Returns the regular net amount.
     *
     * @return NumberInterface
     */
    public function net(): NumberInterface;

    /**
     * Returns the currency key the amounts are in such as 'CHF'.
     *
     * @return string
     */
    public function currencyKey(): string;

    /**
     * Returns the exchange rate used if the price was converted from another currency,
     * e.g. CHF to EUR, otherwise null. Stored with toArray() so an order keeps the rate it was converted with.
     *
     * @return null|ExchangeRateInterface
     */
    public function exchangeRate(): null|ExchangeRateInterface;

    /**
     * Returns a new instance with the specified exchange rate.
     *
     * Only records the exchange rate the amounts were converted with, it does not convert them.
     * Use PriceCalculatorInterface::convert() to convert a price.
     *
     * @param null|ExchangeRateInterface $exchangeRate
     * @return static
     * @throws InvalidArgumentException If the exchange rate is not to the price currency.
     */
    public function withExchangeRate(null|ExchangeRateInterface $exchangeRate): static;

    /**
     * Returns the discount gross amount or the regular gross amount if no discount.
     *
     * @return NumberInterface
     */
    public function discountGross(): NumberInterface;

    /**
     * Returns the discount net amount or the regular net amount if no discount.
     *
     * @return NumberInterface
     */
    public function discountNet(): NumberInterface;

    /**
     * Returns the percentage the discount was calculated from, or null if the discount amounts
     * were given directly or changed by a calculation such as rounding or adding.
     * If set, toArray() stores the percentage instead of the discount amounts.
     *
     * @return null|NumberInterface
     */
    public function percentage(): null|NumberInterface;

    /**
     * Returns true if the price has a discount, otherwise false.
     *
     * @return bool
     */
    public function hasDiscount(): bool;

    /**
     * Returns the discount in percent (unrounded), zero if no discount.
     *
     * @return NumberInterface
     */
    public function discountPercentage(): NumberInterface;

    /**
     * Returns the savings: regular() minus get().
     *
     * @return NumberInterface
     */
    public function savings(): NumberInterface;

    /**
     * Returns a new instance without the discount.
     *
     * @return static
     */
    public function withoutDiscount(): static;

    /**
     * Returns true if gross amounts are used for get(), regular() and savings(), otherwise false.
     *
     * @return bool
     */
    public function usesGross(): bool;

    /**
     * Returns a new instance with the specified usesGross.
     *
     * @param bool $usesGross
     * @return static
     */
    public function withUsesGross(bool $usesGross): static;

    /**
     * Returns the effective price: the discount price if any, otherwise the regular price,
     * gross or net depending on usesGross().
     *
     * @return NumberInterface
     */
    public function get(): NumberInterface;

    /**
     * Returns the regular price, gross or net depending on usesGross().
     *
     * @return NumberInterface
     */
    public function regular(): NumberInterface;

    /**
     * Returns the tax, a NullTax if none.
     *
     * @return TaxInterface
     */
    public function tax(): TaxInterface;

    /**
     * Returns true if the price has a tax (not a NullTax), otherwise false.
     *
     * @return bool
     */
    public function hasTax(): bool;

    /**
     * Returns the tax amount of the effective price (discount gross minus discount net).
     *
     * @return NumberInterface
     */
    public function taxAmount(): NumberInterface;

    /**
     * Returns the tax amount of the regular price (gross minus net).
     *
     * @return NumberInterface
     */
    public function regularTaxAmount(): NumberInterface;

    /**
     * Returns the type such as 'regular', 'break' or 'discount'.
     *
     * @return string
     */
    public function type(): string;

    /**
     * Returns a new instance with the specified type.
     *
     * @param string $type
     * @return static
     */
    public function withType(string $type): static;

    /**
     * Returns the unit if the amounts are per unit (a unit price, see PriceCalculator::unitPrice()),
     * e.g. per 1 roll or per 100 g, otherwise null. Stored with toArray() so an order keeps it.
     *
     * @return null|PriceUnitInterface
     */
    public function unit(): null|PriceUnitInterface;

    /**
     * Returns a new instance with the specified unit.
     *
     * Only labels what the amounts are per, it does not recalculate them.
     * Use PriceCalculatorInterface::unitPrice() to calculate a unit price.
     *
     * @param null|PriceUnitInterface $unit
     * @return static
     */
    public function withUnit(null|PriceUnitInterface $unit): static;

    /**
     * Returns the minimum quantity the price is for.
     *
     * @return int
     */
    public function quantity(): int;

    /**
     * Returns a new instance with the specified minimum quantity.
     *
     * @param int $quantity
     * @return static
     */
    public function withQuantity(int $quantity): static;

    /**
     * Returns the country key the price is for or null if for all.
     *
     * @return null|string
     */
    public function countryKey(): null|string;

    /**
     * Returns a new instance with the specified country key.
     *
     * @param null|string $countryKey
     * @return static
     */
    public function withCountryKey(null|string $countryKey): static;

    /**
     * Returns the role key the price is for or null if for all.
     *
     * @return null|string
     */
    public function roleKey(): null|string;

    /**
     * Returns a new instance with the specified role key.
     *
     * @param null|string $roleKey
     * @return static
     */
    public function withRoleKey(null|string $roleKey): static;

    /**
     * Returns the date the price is valid from or null if not limited.
     *
     * @return null|DateTimeImmutable
     */
    public function from(): null|DateTimeImmutable;

    /**
     * Returns a new instance with the specified from date.
     *
     * @param null|DateTimeImmutable $from
     * @return static
     */
    public function withFrom(null|DateTimeImmutable $from): static;

    /**
     * Returns the date the price is valid to or null if not limited.
     *
     * @return null|DateTimeImmutable
     */
    public function to(): null|DateTimeImmutable;

    /**
     * Returns a new instance with the specified to date.
     *
     * @param null|DateTimeImmutable $to
     * @return static
     */
    public function withTo(null|DateTimeImmutable $to): static;

    /**
     * Returns true if the price is active, otherwise false.
     *
     * @return bool
     */
    public function active(): bool;

    /**
     * Returns a new instance with the specified active.
     *
     * @param bool $active
     * @return static
     */
    public function withActive(bool $active): static;

    /**
     * Returns the priority.
     *
     * @return int
     */
    public function priority(): int;

    /**
     * Returns a new instance with the specified priority.
     *
     * @param int $priority
     * @return static
     */
    public function withPriority(int $priority): static;

    /**
     * Returns the meta data. Extra data not used for calculations.
     *
     * @return array<array-key, mixed>
     */
    public function meta(): array;

    /**
     * Returns the meta value by key or the default value if not exists.
     *
     * @param string $key
     * @param mixed $default
     * @return mixed
     */
    public function metaValue(string $key, mixed $default = null): mixed;

    /**
     * Returns a new instance with the specified meta data.
     *
     * @param array<array-key, mixed> $meta
     * @return static
     */
    public function withMeta(array $meta): static;

    /**
     * Returns the price as array using the same keys as PriceFactoryInterface::createPriceFromArray().
     *
     * The tax is stored as snapshot ('tax') next to the 'tax_id' so a stored order keeps the rate it was
     * calculated with. The exchange rate ('exchange_rate') is only stored if the price was converted,
     * the unit ('unit') only for unit prices.
     *
     * @return array<string, mixed>
     */
    public function toArray(): array;
}