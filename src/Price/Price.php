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
use Tobento\Service\Money\Number\Number;
use Tobento\Service\Money\Number\NumberInterface;
use Tobento\Service\Money\Tax\NullTax;
use Tobento\Service\Money\Tax\TaxInterface;
use DateTimeImmutable;

/**
 * Immutable price with regular and discount amounts, both net and gross.
 *
 * Use the PriceFactory to create prices as it calculates missing net, gross and discount amounts.
 */
class Price implements PriceInterface
{
    /**
     * The date format used for toArray().
     */
    public const DATE_FORMAT = DateTimeImmutable::ATOM;

    /**
     * Create a new Price.
     *
     * @param NumberInterface $gross
     * @param NumberInterface $net
     * @param string $currencyKey The currency the amounts are in such as 'CHF'.
     * @param null|ExchangeRateInterface $exchangeRate The exchange rate used if the price was converted, see exchangeRate().
     * @param null|NumberInterface $discountGross
     * @param null|NumberInterface $discountNet
     * @param null|NumberInterface $percentage The percentage the discount was calculated from, see percentage().
     * @param bool $usesGross
     * @param TaxInterface $tax
     * @param string $type
     * @param null|PriceUnitInterface $unit The unit if the amounts are per unit, see unit().
     * @param int $quantity
     * @param null|string $countryKey
     * @param null|string $roleKey
     * @param null|DateTimeImmutable $from
     * @param null|DateTimeImmutable $to
     * @param bool $active
     * @param int $priority
     * @param array<array-key, mixed> $meta
     * @throws InvalidArgumentException If the currency key is empty or the exchange rate is not to the currency.
     */
    public function __construct(
        protected NumberInterface $gross,
        protected NumberInterface $net,
        protected string $currencyKey,
        protected null|ExchangeRateInterface $exchangeRate = null,
        protected null|NumberInterface $discountGross = null,
        protected null|NumberInterface $discountNet = null,
        protected null|NumberInterface $percentage = null,
        protected bool $usesGross = true,
        protected TaxInterface $tax = new NullTax(),
        protected string $type = 'regular',
        protected null|PriceUnitInterface $unit = null,
        protected int $quantity = 1,
        protected null|string $countryKey = null,
        protected null|string $roleKey = null,
        protected null|DateTimeImmutable $from = null,
        protected null|DateTimeImmutable $to = null,
        protected bool $active = true,
        protected int $priority = 0,
        protected array $meta = [],
    ) {
        if (trim($currencyKey) === '') {
            throw new InvalidArgumentException('Price currency key must not be empty');
        }

        $this->ensureExchangeRateMatches($exchangeRate);
    }

    /**
     * Returns the type such as 'regular', 'break' or 'discount'.
     *
     * @return string
     */
    public function type(): string
    {
        return $this->type;
    }

    /**
     * Returns the effective price: the discount price if any, otherwise the regular price,
     * gross or net depending on usesGross().
     *
     * @return NumberInterface
     */
    public function get(): NumberInterface
    {
        return $this->usesGross() ? $this->discountGross() : $this->discountNet();
    }

    /**
     * Returns the regular price, gross or net depending on usesGross().
     *
     * @return NumberInterface
     */
    public function regular(): NumberInterface
    {
        return $this->usesGross() ? $this->gross() : $this->net();
    }

    /**
     * Returns the regular gross amount.
     *
     * @return NumberInterface
     */
    public function gross(): NumberInterface
    {
        return $this->gross;
    }

    /**
     * Returns the regular net amount.
     *
     * @return NumberInterface
     */
    public function net(): NumberInterface
    {
        return $this->net;
    }

    /**
     * Returns true if the price has a discount, otherwise false.
     *
     * @return bool
     */
    public function hasDiscount(): bool
    {
        return !$this->discountGross()->equals($this->gross())
            || !$this->discountNet()->equals($this->net());
    }

    /**
     * Returns the discount gross amount or the regular gross amount if no discount.
     *
     * @return NumberInterface
     */
    public function discountGross(): NumberInterface
    {
        return $this->discountGross ?? $this->gross();
    }

    /**
     * Returns the discount net amount or the regular net amount if no discount.
     *
     * @return NumberInterface
     */
    public function discountNet(): NumberInterface
    {
        return $this->discountNet ?? $this->net();
    }

    /**
     * Returns the discount in percent (unrounded), zero if no discount.
     *
     * @return NumberInterface
     */
    public function discountPercentage(): NumberInterface
    {
        if (!$this->hasDiscount()) {
            return new Number('0');
        }

        [$regular, $discount] = $this->gross()->isZero()
            ? [$this->net(), $this->discountNet()]
            : [$this->gross(), $this->discountGross()];

        if ($regular->isZero()) {
            return new Number('0');
        }

        return $regular->minus($discount)->multiply('100')->divide($regular);
    }

    /**
     * Returns the percentage the discount was calculated from, or null if the discount amounts
     * were given directly or changed by a calculation such as rounding or adding.
     * If set, toArray() stores the percentage instead of the discount amounts.
     *
     * @return null|NumberInterface
     */
    public function percentage(): null|NumberInterface
    {
        return $this->hasDiscount() ? $this->percentage : null;
    }

    /**
     * Returns the savings: regular() minus get().
     *
     * @return NumberInterface
     */
    public function savings(): NumberInterface
    {
        return $this->regular()->minus($this->get());
    }

    /**
     * Returns the tax, a NullTax if none.
     *
     * @return TaxInterface
     */
    public function tax(): TaxInterface
    {
        return $this->tax;
    }

    /**
     * Returns true if the price has a tax (not a NullTax), otherwise false.
     *
     * @return bool
     */
    public function hasTax(): bool
    {
        return !$this->tax() instanceof NullTax;
    }

    /**
     * Returns the tax amount of the effective price (discount gross minus discount net).
     *
     * @return NumberInterface
     */
    public function taxAmount(): NumberInterface
    {
        return $this->discountGross()->minus($this->discountNet());
    }

    /**
     * Returns the tax amount of the regular price (gross minus net).
     *
     * @return NumberInterface
     */
    public function regularTaxAmount(): NumberInterface
    {
        return $this->gross()->minus($this->net());
    }

    /**
     * Returns true if gross amounts are used for get(), regular() and savings(), otherwise false.
     *
     * @return bool
     */
    public function usesGross(): bool
    {
        return $this->usesGross;
    }

    /**
     * Returns a new instance with the specified usesGross.
     *
     * @param bool $usesGross
     * @return static
     */
    public function withUsesGross(bool $usesGross): static
    {
        $new = clone $this;
        $new->usesGross = $usesGross;
        return $new;
    }

    /**
     * Returns a new instance without the discount.
     *
     * @return static
     */
    public function withoutDiscount(): static
    {
        $new = clone $this;
        $new->discountGross = null;
        $new->discountNet = null;
        $new->percentage = null;
        return $new;
    }

    /**
     * Returns a new instance with the specified type.
     *
     * @param string $type
     * @return static
     */
    public function withType(string $type): static
    {
        $new = clone $this;
        $new->type = $type;
        return $new;
    }

    /**
     * Returns the currency key the amounts are in such as 'CHF'.
     *
     * @return string
     */
    public function currencyKey(): string
    {
        return $this->currencyKey;
    }

    /**
     * Returns the exchange rate used if the price was converted from another currency,
     * e.g. CHF to EUR, otherwise null. Stored with toArray() so an order keeps the rate it was converted with.
     *
     * @return null|ExchangeRateInterface
     */
    public function exchangeRate(): null|ExchangeRateInterface
    {
        return $this->exchangeRate;
    }

    /**
     * Returns a new instance with the specified exchange rate.
     *
     * Only records the exchange rate the amounts were converted with, it does not convert them.
     * Use PriceCalculator::convert() to convert a price.
     *
     * @param null|ExchangeRateInterface $exchangeRate
     * @return static
     * @throws InvalidArgumentException If the exchange rate is not to the price currency.
     */
    public function withExchangeRate(null|ExchangeRateInterface $exchangeRate): static
    {
        $this->ensureExchangeRateMatches($exchangeRate);

        $new = clone $this;
        $new->exchangeRate = $exchangeRate;
        return $new;
    }

    /**
     * Returns the unit if the amounts are per unit (a unit price, see PriceCalculator::unitPrice()),
     * e.g. per 1 roll or per 100 g, otherwise null. Stored with toArray() so an order keeps it.
     *
     * @return null|PriceUnitInterface
     */
    public function unit(): null|PriceUnitInterface
    {
        return $this->unit;
    }

    /**
     * Returns a new instance with the specified unit.
     *
     * Only labels what the amounts are per, it does not recalculate them.
     * Use PriceCalculator::unitPrice() to calculate a unit price.
     *
     * @param null|PriceUnitInterface $unit
     * @return static
     */
    public function withUnit(null|PriceUnitInterface $unit): static
    {
        $new = clone $this;
        $new->unit = $unit;
        return $new;
    }

    /**
     * Returns the country key the price is for or null if for all.
     *
     * @return null|string
     */
    public function countryKey(): null|string
    {
        return $this->countryKey;
    }

    /**
     * Returns a new instance with the specified country key.
     *
     * @param null|string $countryKey
     * @return static
     */
    public function withCountryKey(null|string $countryKey): static
    {
        $new = clone $this;
        $new->countryKey = $countryKey;
        return $new;
    }

    /**
     * Returns the role key the price is for or null if for all.
     *
     * @return null|string
     */
    public function roleKey(): null|string
    {
        return $this->roleKey;
    }

    /**
     * Returns a new instance with the specified role key.
     *
     * @param null|string $roleKey
     * @return static
     */
    public function withRoleKey(null|string $roleKey): static
    {
        $new = clone $this;
        $new->roleKey = $roleKey;
        return $new;
    }

    /**
     * Returns the minimum quantity the price is for.
     *
     * @return int
     */
    public function quantity(): int
    {
        return $this->quantity;
    }

    /**
     * Returns a new instance with the specified minimum quantity.
     *
     * @param int $quantity
     * @return static
     */
    public function withQuantity(int $quantity): static
    {
        $new = clone $this;
        $new->quantity = $quantity;
        return $new;
    }

    /**
     * Returns the date the price is valid from or null if not limited.
     *
     * @return null|DateTimeImmutable
     */
    public function from(): null|DateTimeImmutable
    {
        return $this->from;
    }

    /**
     * Returns a new instance with the specified from date.
     *
     * @param null|DateTimeImmutable $from
     * @return static
     */
    public function withFrom(null|DateTimeImmutable $from): static
    {
        $new = clone $this;
        $new->from = $from;
        return $new;
    }

    /**
     * Returns the date the price is valid to or null if not limited.
     *
     * @return null|DateTimeImmutable
     */
    public function to(): null|DateTimeImmutable
    {
        return $this->to;
    }

    /**
     * Returns a new instance with the specified to date.
     *
     * @param null|DateTimeImmutable $to
     * @return static
     */
    public function withTo(null|DateTimeImmutable $to): static
    {
        $new = clone $this;
        $new->to = $to;
        return $new;
    }

    /**
     * Returns true if the price is active, otherwise false.
     *
     * @return bool
     */
    public function active(): bool
    {
        return $this->active;
    }

    /**
     * Returns a new instance with the specified active.
     *
     * @param bool $active
     * @return static
     */
    public function withActive(bool $active): static
    {
        $new = clone $this;
        $new->active = $active;
        return $new;
    }

    /**
     * Returns the priority.
     *
     * @return int
     */
    public function priority(): int
    {
        return $this->priority;
    }

    /**
     * Returns a new instance with the specified priority.
     *
     * @param int $priority
     * @return static
     */
    public function withPriority(int $priority): static
    {
        $new = clone $this;
        $new->priority = $priority;
        return $new;
    }

    /**
     * Returns the meta data. Extra data not used for calculations.
     *
     * @return array<array-key, mixed>
     */
    public function meta(): array
    {
        return $this->meta;
    }

    /**
     * Returns the meta value by key or the default value if not exists.
     *
     * @param string $key
     * @param mixed $default
     * @return mixed
     */
    public function metaValue(string $key, mixed $default = null): mixed
    {
        $meta = $this->meta();

        return array_key_exists($key, $meta) ? $meta[$key] : $default;
    }

    /**
     * Returns a new instance with the specified meta data.
     *
     * @param array<array-key, mixed> $meta
     * @return static
     */
    public function withMeta(array $meta): static
    {
        $new = clone $this;
        $new->meta = $meta;
        return $new;
    }

    /**
     * Returns the price as array using the same keys as PriceFactoryInterface::createPriceFromArray().
     *
     * The tax is stored as snapshot ('tax') next to the 'tax_id' so a stored order keeps the rate it was
     * calculated with. The exchange rate ('exchange_rate') is only stored if the price was converted,
     * the unit ('unit') only for unit prices.
     *
     * @return array<string, mixed>
     */
    public function toArray(): array
    {
        $array = [
            'type' => $this->type(),
            'net' => $this->net()->value(),
            'gross' => $this->gross()->value(),
        ];

        if ($this->hasDiscount() && $this->percentage() !== null) {
            // store the percentage so the discount follows a changed regular price on load:
            $array['percentage'] = $this->percentage()->value();
        } elseif ($this->hasDiscount()) {
            $array['discount_net'] = $this->discountNet()->value();
            $array['discount_gross'] = $this->discountGross()->value();
        }

        $array['tax_id'] = $this->tax()->id();

        if ($this->hasTax()) {
            $array['tax'] = $this->tax()->toArray();
        }

        $array['currency_key'] = $this->currencyKey();

        if ($this->exchangeRate() !== null) {
            $array['exchange_rate'] = $this->exchangeRate()->toArray();
        }

        if ($this->unit() !== null) {
            $array['unit'] = $this->unit()->toArray();
        }

        return array_merge($array, [
            'country_key' => $this->countryKey(),
            'role_key' => $this->roleKey(),
            'quantity' => $this->quantity(),
            'from' => $this->from()?->format(static::DATE_FORMAT),
            'to' => $this->to()?->format(static::DATE_FORMAT),
            'active' => $this->active(),
            'priority' => $this->priority(),
            'meta' => $this->meta(),
        ]);
    }

    /**
     * Returns the price as array for json.
     *
     * @return array<string, mixed>
     */
    public function jsonSerialize(): array
    {
        return $this->toArray();
    }

    /**
     * Ensures the exchange rate is to the price currency, so a stored price never records
     * a conversion its amounts do not match.
     *
     * @param null|ExchangeRateInterface $exchangeRate
     * @return void
     */
    protected function ensureExchangeRateMatches(null|ExchangeRateInterface $exchangeRate): void
    {
        if ($exchangeRate === null || $exchangeRate->to() === $this->currencyKey()) {
            return;
        }

        throw new InvalidArgumentException(sprintf(
            'Exchange rate [%s to %s] does not match the price currency [%s]',
            $exchangeRate->from(),
            $exchangeRate->to(),
            $this->currencyKey(),
        ));
    }
}