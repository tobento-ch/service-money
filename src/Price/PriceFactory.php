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

use Tobento\Service\Money\Currency\ExchangeRateFactory;
use Tobento\Service\Money\Currency\ExchangeRateFactoryInterface;
use Tobento\Service\Money\Currency\ExchangeRateInterface;
use Tobento\Service\Money\Exception\InvalidArgumentException;
use Tobento\Service\Money\Exception\InvalidNumberException;
use Tobento\Service\Money\Exception\PriceCreateException;
use Tobento\Service\Money\Number\NumberFactory;
use Tobento\Service\Money\Number\NumberFactoryInterface;
use Tobento\Service\Money\Number\NumberInterface;
use Tobento\Service\Money\Tax\NullTax;
use Tobento\Service\Money\Tax\TaxFactory;
use Tobento\Service\Money\Tax\TaxFactoryInterface;
use Tobento\Service\Money\Tax\TaxInterface;
use Tobento\Service\Money\Tax\Taxes;
use Tobento\Service\Money\Tax\TaxesInterface;
use DateTimeImmutable;
use DateTimeInterface;
use DateTimeZone;
use Throwable;

/**
 * PriceFactory
 */
class PriceFactory implements PriceFactoryInterface
{
    /**
     * Create a new PriceFactory.
     *
     * @param string $defaultCurrencyKey Used if a price has no currency key such as 'CHF'.
     * @param NumberFactoryInterface $numberFactory
     * @param TaxesInterface $taxes Used to resolve tax ids.
     * @param PriceCalculatorInterface $calculator Used to calculate missing amounts.
     * @param bool $usesGross
     * @param null|DateTimeZone $timezone Used to parse date strings without offset, null for the default timezone.
     * @param ExchangeRateFactoryInterface $exchangeRateFactory Used to create stored exchange rates.
     * @param PriceUnitFactoryInterface $priceUnitFactory Used to create stored units of unit prices.
     * @param TaxFactoryInterface $taxFactory Used to create stored tax snapshots.
     * @throws InvalidArgumentException If the default currency key is empty.
     */
    public function __construct(
        protected string $defaultCurrencyKey,
        protected NumberFactoryInterface $numberFactory = new NumberFactory(),
        protected TaxesInterface $taxes = new Taxes(),
        protected PriceCalculatorInterface $calculator = new PriceCalculator(),
        protected bool $usesGross = true,
        protected null|DateTimeZone $timezone = null,
        protected ExchangeRateFactoryInterface $exchangeRateFactory = new ExchangeRateFactory(),
        protected PriceUnitFactoryInterface $priceUnitFactory = new PriceUnitFactory(),
        protected TaxFactoryInterface $taxFactory = new TaxFactory(),
    ) {
        $this->ensureCurrencyKey($defaultCurrencyKey);
    }

    /**
     * Returns a new instance with the specified calculator.
     *
     * @param PriceCalculatorInterface $calculator
     * @return static
     */
    public function withCalculator(PriceCalculatorInterface $calculator): static
    {
        $new = clone $this;
        $new->calculator = $calculator;
        return $new;
    }

    /**
     * Returns the calculator.
     *
     * @return PriceCalculatorInterface
     */
    public function calculator(): PriceCalculatorInterface
    {
        return $this->calculator;
    }

    /**
     * Returns a new instance with the specified default currency key,
     * used if a price has no currency key.
     *
     * @param string $currencyKey
     * @return static
     * @throws InvalidArgumentException If the currency key is empty.
     */
    public function withDefaultCurrencyKey(string $currencyKey): static
    {
        $this->ensureCurrencyKey($currencyKey);

        $new = clone $this;
        $new->defaultCurrencyKey = $currencyKey;
        return $new;
    }

    /**
     * Returns the default currency key.
     *
     * @return string
     */
    public function defaultCurrencyKey(): string
    {
        return $this->defaultCurrencyKey;
    }

    /**
     * Returns a new instance with the specified timezone used to parse date strings without offset.
     *
     * @param DateTimeZone $timezone
     * @return static
     */
    public function withTimezone(DateTimeZone $timezone): static
    {
        $new = clone $this;
        $new->timezone = $timezone;
        return $new;
    }

    /**
     * Returns the timezone used to parse date strings without offset.
     * Falls back to the default timezone (date_default_timezone_get()).
     *
     * @return DateTimeZone
     */
    public function timezone(): DateTimeZone
    {
        return $this->timezone ?? new DateTimeZone(date_default_timezone_get());
    }

    /**
     * Returns a new instance with the specified taxes used to resolve tax ids.
     *
     * @param TaxesInterface $taxes
     * @return static
     */
    public function withTaxes(TaxesInterface $taxes): static
    {
        $new = clone $this;
        $new->taxes = $taxes;
        return $new;
    }

    /**
     * Returns the taxes.
     *
     * @return TaxesInterface
     */
    public function taxes(): TaxesInterface
    {
        return $this->taxes;
    }

    /**
     * Returns a new instance with the specified usesGross set on created prices.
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
     * Returns true if created prices use gross amounts, otherwise false.
     *
     * @return bool
     */
    public function usesGross(): bool
    {
        return $this->usesGross;
    }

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
    ): PriceInterface {
        try {
            $tax = $this->resolveTax($tax);

            // regular amounts:
            $net = $this->toNumber($net);
            $gross = $this->toNumber($gross);

            if ($net === null && $gross === null) {
                $net = $gross = $this->numberFactory->createNumber('0');
            } elseif ($gross === null) {
                $gross = $this->calculator->grossFromNet($net, $tax);
            } elseif ($net === null) {
                $net = $this->calculator->netFromGross($gross, $tax);
            }

            // discount amounts:
            $discountNet = $this->toNumber($discountNet);
            $discountGross = $this->toNumber($discountGross);
            $percentage = $this->toNumber($percentage);
            $percentageSource = null;

            if ($discountNet === null && $discountGross === null) {
                if ($percentage !== null && !$percentage->isZero()) {
                    $discountNet = $this->calculator->reduceByPercentage($net, $percentage);
                    $discountGross = $this->calculator->reduceByPercentage($gross, $percentage);
                    $percentageSource = $percentage;
                }
            } elseif ($discountGross === null) {
                $discountGross = $this->calculator->grossFromNet($discountNet, $tax);
            } elseif ($discountNet === null) {
                $discountNet = $this->calculator->netFromGross($discountGross, $tax);
            }

            return new Price(
                gross: $gross,
                net: $net,
                discountGross: $discountGross,
                discountNet: $discountNet,
                tax: $tax,
                type: $type,
                usesGross: $this->usesGross,
                currencyKey: $currencyKey ?? $this->defaultCurrencyKey,
                countryKey: $countryKey,
                roleKey: $roleKey,
                quantity: $quantity,
                from: $this->toDate($from),
                to: $this->toDate($to),
                active: $active,
                priority: $priority,
                meta: $meta,
                percentage: $percentageSource,
                exchangeRate: $exchangeRate,
                unit: $unit,
            );
        } catch (PriceCreateException $e) {
            throw $e;
        } catch (InvalidArgumentException $e) {
            throw new PriceCreateException(message: $e->getMessage(), previous: $e);
        }
    }

    /**
     * Create a new Price from an array such as stored product prices or order prices.
     *
     * @param array<string, mixed> $price
     * @return PriceInterface
     * @throws PriceCreateException
     */
    public function createPriceFromArray(array $price): PriceInterface
    {
        try {
            return $this->createPrice(
                net: $this->arrayNumber($price, 'net'),
                gross: $this->arrayNumber($price, 'gross'),
                tax: $this->arrayTax($price),
                discountNet: $this->arrayNumber($price, 'discount_net'),
                discountGross: $this->arrayNumber($price, 'discount_gross'),
                percentage: $this->arrayNumber($price, 'percentage'),
                type: $this->arrayString($price, 'type') ?? 'regular',
                currencyKey: $this->arrayString($price, 'currency_key'),
                countryKey: $this->arrayString($price, 'country_key'),
                roleKey: $this->arrayString($price, 'role_key'),
                quantity: $this->arrayInt($price, 'quantity') ?? 1,
                from: $this->arrayDate($price, 'from'),
                to: $this->arrayDate($price, 'to'),
                active: $this->arrayBool($price, 'active') ?? true,
                priority: $this->arrayInt($price, 'priority') ?? 0,
                meta: $this->arrayMeta($price),
                exchangeRate: $this->arrayExchangeRate($price),
                unit: $this->arrayUnit($price),
            );
        } catch (InvalidArgumentException $e) {
            // with the given data, e.g. to log which stored data is invalid:
            throw new PriceCreateException(data: $price, message: $e->getMessage(), previous: $e);
        }
    }

    /**
     * Returns the resolved tax. Null and unknown tax ids resolve to a NullTax.
     *
     * @param null|TaxInterface|int|string $tax
     * @return TaxInterface
     */
    protected function resolveTax(null|TaxInterface|int|string $tax): TaxInterface
    {
        if ($tax instanceof TaxInterface) {
            return $tax;
        }

        if ($tax === null) {
            return new NullTax();
        }

        return $this->taxes->get($tax) ?? new NullTax();
    }

    /**
     * Returns the number or null.
     *
     * @param null|NumberInterface|string|int|float $num
     * @return null|NumberInterface
     */
    protected function toNumber(null|NumberInterface|string|int|float $num): null|NumberInterface
    {
        if ($num === null) {
            return null;
        }

        return $this->numberFactory->createNumber($num);
    }

    /**
     * Returns the date or null.
     *
     * @param null|DateTimeInterface|string $date
     * @return null|DateTimeImmutable
     */
    protected function toDate(null|DateTimeInterface|string $date): null|DateTimeImmutable
    {
        if ($date === null) {
            return null;
        }

        if ($date instanceof DateTimeInterface) {
            return DateTimeImmutable::createFromInterface($date);
        }

        try {
            return new DateTimeImmutable($date, $this->timezone());
        } catch (Throwable $e) {
            throw new InvalidArgumentException(sprintf('Invalid date [%s]', $date), 0, $e);
        }
    }

    /**
     * Returns the tax from the 'tax' snapshot if any, otherwise the 'tax_id' to resolve from the taxes.
     * The snapshot is created by the tax factory; without a tax id (or the id 0) or without a rate it is no tax.
     *
     * @param array<string, mixed> $array
     * @return null|TaxInterface|int|string
     */
    protected function arrayTax(array $array): null|TaxInterface|int|string
    {
        $taxId = $this->arrayValue($array, 'tax_id');

        if ($taxId !== null && !is_int($taxId) && !is_string($taxId)) {
            throw new InvalidArgumentException('Invalid tax id value for [tax_id]');
        }

        $snapshot = $this->arrayValue($array, 'tax');

        if ($snapshot === null) {
            return $taxId;
        }

        if (!is_array($snapshot)) {
            throw new InvalidArgumentException('Invalid tax value for [tax], an array expected');
        }

        // a snapshot without an id uses the tax_id:
        $snapshot['id'] = $this->arrayValue($snapshot, 'id') ?? $taxId;

        return $this->taxFactory->createTaxFromArray($snapshot);
    }

    /**
     * Returns the exchange rate from the 'exchange_rate' key or null if not set.
     *
     * @param array<string, mixed> $array
     * @return null|ExchangeRateInterface
     */
    protected function arrayExchangeRate(array $array): null|ExchangeRateInterface
    {
        $exchangeRate = $this->arrayValue($array, 'exchange_rate');

        if ($exchangeRate === null || $exchangeRate instanceof ExchangeRateInterface) {
            return $exchangeRate;
        }

        if (!is_array($exchangeRate)) {
            throw new InvalidArgumentException('Invalid exchange rate value for [exchange_rate], an array expected');
        }

        return $this->exchangeRateFactory->createExchangeRateFromArray($exchangeRate);
    }

    /**
     * Returns the unit from the 'unit' key or null if not set.
     *
     * @param array<string, mixed> $array
     * @return null|PriceUnitInterface
     */
    protected function arrayUnit(array $array): null|PriceUnitInterface
    {
        $unit = $this->arrayValue($array, 'unit');

        if ($unit === null || $unit instanceof PriceUnitInterface) {
            return $unit;
        }

        if (!is_array($unit)) {
            throw new InvalidArgumentException('Invalid unit value for [unit], an array expected');
        }

        return $this->priceUnitFactory->createPriceUnitFromArray($unit);
    }

    /**
     * Returns the meta data from the 'meta' key, an empty array if not set.
     *
     * @param array<string, mixed> $array
     * @return array<array-key, mixed>
     */
    protected function arrayMeta(array $array): array
    {
        $meta = $this->arrayValue($array, 'meta');

        if ($meta === null) {
            return [];
        }

        if (!is_array($meta)) {
            throw new InvalidArgumentException('Invalid meta value for [meta], an array expected');
        }

        return $meta;
    }

    /**
     * Ensures a valid currency key.
     *
     * @param string $currencyKey
     * @return void
     */
    protected function ensureCurrencyKey(string $currencyKey): void
    {
        if (trim($currencyKey) === '') {
            throw new InvalidArgumentException('Currency key must not be empty');
        }
    }

    /**
     * Returns the array value or null if not set or empty string.
     *
     * @param array<string, mixed> $array
     * @param string $key
     * @return mixed
     */
    protected function arrayValue(array $array, string $key): mixed
    {
        $value = $array[$key] ?? null;

        if (is_string($value)) {
            $value = trim($value);
            return $value === '' ? null : $value;
        }

        return $value;
    }

    /**
     * Returns the array value as string or null.
     *
     * @param array<string, mixed> $array
     * @param string $key
     * @return null|string
     */
    protected function arrayString(array $array, string $key): null|string
    {
        $value = $this->arrayValue($array, $key);

        if ($value === null || is_string($value)) {
            return $value;
        }

        throw new InvalidArgumentException(sprintf('Invalid string value for [%s]', $key));
    }

    /**
     * Returns the array value as date or date string or null.
     *
     * @param array<string, mixed> $array
     * @param string $key
     * @return null|DateTimeInterface|string
     */
    protected function arrayDate(array $array, string $key): null|DateTimeInterface|string
    {
        $value = $this->arrayValue($array, $key);

        if ($value === null || is_string($value) || $value instanceof DateTimeInterface) {
            return $value;
        }

        throw new InvalidArgumentException(sprintf('Invalid date value for [%s]', $key));
    }

    /**
     * Returns the array value as bool or null, accepting bool, 0/1 and '0'/'1'.
     *
     * @param array<string, mixed> $array
     * @param string $key
     * @return null|bool
     */
    protected function arrayBool(array $array, string $key): null|bool
    {
        $value = $this->arrayValue($array, $key);

        return match (true) {
            $value === null => null,
            is_bool($value) => $value,
            $value === 1, $value === '1' => true,
            $value === 0, $value === '0' => false,
            default => throw new InvalidArgumentException(sprintf('Invalid boolean value for [%s]', $key)),
        };
    }

    /**
     * Returns the array value as int or null.
     *
     * @param array<string, mixed> $array
     * @param string $key
     * @return null|int
     */
    protected function arrayInt(array $array, string $key): null|int
    {
        $value = $this->arrayValue($array, $key);

        if ($value === null || is_int($value)) {
            return $value;
        }

        if (is_string($value) && preg_match('/^[+-]?\d+$/', $value)) {
            return (int)$value;
        }

        throw new InvalidArgumentException(sprintf('Invalid integer value for [%s]', $key));
    }

    /**
     * Returns the array value as number value or null.
     *
     * @param array<string, mixed> $array
     * @param string $key
     * @return null|NumberInterface|string|int|float
     */
    protected function arrayNumber(array $array, string $key): null|NumberInterface|string|int|float
    {
        $value = $this->arrayValue($array, $key);

        if ($value === null || $value instanceof NumberInterface || is_string($value) || is_int($value) || is_float($value)) {
            return $value;
        }

        throw new InvalidNumberException($value);
    }
}