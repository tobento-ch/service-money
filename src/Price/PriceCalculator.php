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

use DateTimeImmutable;
use DateTimeInterface;
use RoundingMode;
use Tobento\Service\Money\Currency\CurrencyConverterInterface;
use Tobento\Service\Money\Currency\CurrencyInterface;
use Tobento\Service\Money\Currency\ExchangeRateInterface;
use Tobento\Service\Money\Exception\CurrencyMismatchException;
use Tobento\Service\Money\Exception\ExchangeRateNotFoundException;
use Tobento\Service\Money\Exception\InvalidArgumentException;
use Tobento\Service\Money\Exception\LogicException;
use Tobento\Service\Money\Exception\NumberCreateException;
use Tobento\Service\Money\Number\NumberFactory;
use Tobento\Service\Money\Number\NumberFactoryInterface;
use Tobento\Service\Money\Number\NumberInterface;
use Tobento\Service\Money\Tax\Breakdown\LineTaxBreakdownStrategy;
use Tobento\Service\Money\Tax\Breakdown\TaxBreakdownInterface;
use Tobento\Service\Money\Tax\Breakdown\TaxBreakdownStrategyInterface;
use Tobento\Service\Money\Tax\MixedTax;
use Tobento\Service\Money\Tax\TaxInterface;

/**
 * Stateless calculator for prices. All methods return new instances.
 */
class PriceCalculator implements PriceCalculatorInterface
{
    /**
     * Create a new PriceCalculator.
     *
     * @param null|CurrencyConverterInterface $currencyConverter Required for convert().
     * @param NumberFactoryInterface $numberFactory
     * @param TaxBreakdownStrategyInterface $taxBreakdownStrategy Used by taxBreakdown().
     */
    public function __construct(
        protected null|CurrencyConverterInterface $currencyConverter = null,
        protected NumberFactoryInterface $numberFactory = new NumberFactory(),
        protected TaxBreakdownStrategyInterface $taxBreakdownStrategy = new LineTaxBreakdownStrategy(),
    ) {}

    /**
     * Returns a new instance with the specified tax breakdown strategy, e.g. new GrossTaxBreakdownStrategy().
     *
     * @param TaxBreakdownStrategyInterface $taxBreakdownStrategy
     * @return static
     */
    public function withTaxBreakdownStrategy(TaxBreakdownStrategyInterface $taxBreakdownStrategy): static
    {
        $new = clone $this;
        $new->taxBreakdownStrategy = $taxBreakdownStrategy;
        return $new;
    }

    /**
     * Returns the tax breakdown strategy.
     *
     * @return TaxBreakdownStrategyInterface
     */
    public function taxBreakdownStrategy(): TaxBreakdownStrategyInterface
    {
        return $this->taxBreakdownStrategy;
    }

    /**
     * Returns a new instance with the specified currency converter.
     *
     * @param CurrencyConverterInterface $currencyConverter
     * @return static
     */
    public function withCurrencyConverter(CurrencyConverterInterface $currencyConverter): static
    {
        $new = clone $this;
        $new->currencyConverter = $currencyConverter;
        return $new;
    }

    /**
     * Returns the currency converter or null if none.
     *
     * @return null|CurrencyConverterInterface
     */
    public function currencyConverter(): null|CurrencyConverterInterface
    {
        return $this->currencyConverter;
    }

    /**
     * Returns the gross amount from the net amount: net * (100 + rate) / 100.
     *
     * @param NumberInterface $net
     * @param TaxInterface $tax
     * @return NumberInterface
     * @throws InvalidArgumentException If the tax is a MixedTax, as it has no rate.
     */
    public function grossFromNet(NumberInterface $net, TaxInterface $tax): NumberInterface
    {
        $this->ensureNotMixedTax($tax);

        $rate = $tax->rate();

        if ($rate->isZero()) {
            return $net;
        }

        return $net->multiply($rate->plus('100'))->divide('100');
    }

    /**
     * Returns the net amount from the gross amount: gross * 100 / (100 + rate).
     *
     * @param NumberInterface $gross
     * @param TaxInterface $tax
     * @return NumberInterface
     * @throws InvalidArgumentException If the tax is a MixedTax, as it has no rate.
     */
    public function netFromGross(NumberInterface $gross, TaxInterface $tax): NumberInterface
    {
        $this->ensureNotMixedTax($tax);

        $rate = $tax->rate();

        if ($rate->isZero()) {
            return $gross;
        }

        return $gross->multiply('100')->divide($rate->plus('100'));
    }

    /**
     * Returns the amount reduced by the percentage: amount - amount * percentage / 100.
     *
     * @param NumberInterface $amount
     * @param NumberInterface $percentage
     * @return NumberInterface
     */
    public function reduceByPercentage(NumberInterface $amount, NumberInterface $percentage): NumberInterface
    {
        return $amount->minus($amount->multiply($percentage)->divide('100'));
    }

    /**
     * Returns a new price with the specified tax. Keeps the gross amounts and recalculates
     * the net amounts, or keeps the net amounts and recalculates the gross amounts.
     *
     * @param PriceInterface $price
     * @param TaxInterface $tax
     * @param bool $keepGross
     * @return PriceInterface
     */
    public function recalculate(PriceInterface $price, TaxInterface $tax, bool $keepGross = true): PriceInterface
    {
        if ($keepGross) {
            return $this->createFrom(
                price: $price,
                gross: $price->gross(),
                net: $this->netFromGross($price->gross(), $tax),
                discountGross: $price->hasDiscount() ? $price->discountGross() : null,
                discountNet: $price->hasDiscount() ? $this->netFromGross($price->discountGross(), $tax) : null,
                tax: $tax,
                percentage: $price->percentage(),
            );
        }

        return $this->createFrom(
            price: $price,
            gross: $this->grossFromNet($price->net(), $tax),
            net: $price->net(),
            discountGross: $price->hasDiscount() ? $this->grossFromNet($price->discountNet(), $tax) : null,
            discountNet: $price->hasDiscount() ? $price->discountNet() : null,
            tax: $tax,
            percentage: $price->percentage(),
        );
    }

    /**
     * Returns a new price with the discount calculated from the regular amounts.
     * Replaces an existing discount, a zero percentage removes the discount.
     *
     * @param PriceInterface $price
     * @param NumberInterface|string|int $percentage A discount in percent such as 20.
     * @return PriceInterface
     * @throws NumberCreateException
     */
    public function discount(PriceInterface $price, NumberInterface|string|int $percentage): PriceInterface
    {
        $percentage = $this->toNumber($percentage);

        if ($percentage->isZero()) {
            return $price->withoutDiscount();
        }

        return $this->createFrom(
            price: $price,
            gross: $price->gross(),
            net: $price->net(),
            discountGross: $this->reduceByPercentage($price->gross(), $percentage),
            discountNet: $this->reduceByPercentage($price->net(), $percentage),
            percentage: $percentage,
        );
    }

    /**
     * Returns a new price converted to the specified currency (unrounded).
     * The exchange rate used is set on the price, see PriceInterface::exchangeRate(),
     * so an order keeps the rate it was converted with.
     *
     * @param PriceInterface $price
     * @param string $currencyKey
     * @return PriceInterface
     * @throws ExchangeRateNotFoundException
     */
    public function convert(PriceInterface $price, string $currencyKey): PriceInterface
    {
        $from = $price->currencyKey();

        if ($from === $currencyKey) {
            return $price;
        }

        if ($this->currencyConverter === null) {
            throw new LogicException('PriceCalculator needs a currency converter to convert prices');
        }

        // get the rate once so all amounts are converted with the same rate as stored:
        $rate = $this->currencyConverter->rate($from, $currencyKey);

        $convert = fn (NumberInterface $amount): NumberInterface
            => $amount->multiply($rate->rate());

        return $this->createFrom(
            price: $price,
            gross: $convert($price->gross()),
            net: $convert($price->net()),
            discountGross: $price->hasDiscount() ? $convert($price->discountGross()) : null,
            discountNet: $price->hasDiscount() ? $convert($price->discountNet()) : null,
            currencyKey: $currencyKey,
            percentage: $price->percentage(),
        )->withExchangeRate($rate);
    }

    /**
     * Returns a new price rounded by the currency: net amounts by the net rounding step,
     * gross amounts by the gross rounding step, both to the currency decimals.
     *
     * @param PriceInterface $price
     * @param CurrencyInterface $currency
     * @param RoundingMode $mode
     * @return PriceInterface
     * @throws CurrencyMismatchException If the currency is not the price currency.
     */
    public function round(
        PriceInterface $price,
        CurrencyInterface $currency,
        RoundingMode $mode = RoundingMode::HalfAwayFromZero,
    ): PriceInterface {
        $this->ensureSameCurrency($price->currencyKey(), $currency->key());

        $net = fn (NumberInterface $amount): NumberInterface
            => $this->roundAmount($amount, $currency->roundingNet(), $currency->decimals(), $mode);

        $gross = fn (NumberInterface $amount): NumberInterface
            => $this->roundAmount($amount, $currency->roundingGross(), $currency->decimals(), $mode);

        return $this->createFrom(
            price: $price,
            gross: $gross($price->gross()),
            net: $net($price->net()),
            discountGross: $price->hasDiscount() ? $gross($price->discountGross()) : null,
            discountNet: $price->hasDiscount() ? $net($price->discountNet()) : null,
        );
    }

    /**
     * Returns a new price with the regular and discount amounts of both prices added.
     * The other fields are taken from the first price. The tax is kept if both prices
     * have the same tax, otherwise it is a MixedTax (has tax, but no single rate), a NullTax only if all have no tax.
     * The exchange rate and the unit are kept if both prices have the same, otherwise they are null.
     *
     * @param PriceInterface $price
     * @param PriceInterface $other
     * @return PriceInterface
     * @throws CurrencyMismatchException
     */
    public function add(PriceInterface $price, PriceInterface $other): PriceInterface
    {
        return $this->combine($price, $other, subtract: false);
    }

    /**
     * Returns a new price with the regular and discount amounts of all prices added, e.g. for a cart total.
     * Line prices are added by their prices, e.g. sum($itemTotals, $shippingPrice).
     * The other fields are taken from the first price. The tax is kept if all prices have
     * the same tax, otherwise it is a MixedTax (has tax, but no single rate), a NullTax only if all have no tax.
     * The exchange rate and the unit are kept if all prices have the same, otherwise they are null.
     *
     * @param PriceInterface|LinePricesInterface ...$prices
     * @return PriceInterface
     * @throws InvalidArgumentException If no prices are given, also if all line prices are empty.
     */
    public function sum(PriceInterface|LinePricesInterface ...$prices): PriceInterface
    {
        $priceList = $this->toPriceList($prices);
        $this->ensurePrices($priceList);

        $total = null;

        foreach ($priceList as $price) {
            $total = $total === null ? $price : $this->add($total, $price);
        }

        if ($total === null) {
            throw new InvalidArgumentException('At least one price is required');
        }

        return $total;
    }

    /**
     * Returns a new price with the regular and discount amounts of the other price subtracted.
     *
     * @param PriceInterface $price
     * @param PriceInterface $other
     * @return PriceInterface
     * @throws CurrencyMismatchException
     */
    public function subtract(PriceInterface $price, PriceInterface $other): PriceInterface
    {
        return $this->combine($price, $other, subtract: true);
    }

    /**
     * Returns a new price with the regular and discount amounts multiplied, e.g. by the quantity for a line total.
     *
     * @param PriceInterface $price
     * @param NumberInterface|string|int $quantity
     * @return PriceInterface
     * @throws NumberCreateException
     */
    public function multiply(PriceInterface $price, NumberInterface|string|int $quantity): PriceInterface
    {
        $quantity = $this->toNumber($quantity);

        return $this->createFrom(
            price: $price,
            gross: $price->gross()->multiply($quantity),
            net: $price->net()->multiply($quantity),
            discountGross: $price->hasDiscount() ? $price->discountGross()->multiply($quantity) : null,
            discountNet: $price->hasDiscount() ? $price->discountNet()->multiply($quantity) : null,
            percentage: $price->percentage(),
        );
    }

    /**
     * Returns a new price with the effective amounts of the regular price as regular amounts
     * and the effective amounts of the price as discount amounts, e.g. to show a price break
     * as discount of the default price. Returns the price unchanged if it is not cheaper.
     *
     * @param PriceInterface $price
     * @param PriceInterface $regular
     * @return PriceInterface
     * @throws CurrencyMismatchException
     */
    public function withRegular(PriceInterface $price, PriceInterface $regular): PriceInterface
    {
        $this->ensureSameCurrency($price->currencyKey(), $regular->currencyKey());

        $isCheaper = $price->usesGross()
            ? $price->discountGross()->compare($regular->discountGross()) < 0
            : $price->discountNet()->compare($regular->discountNet()) < 0;

        if (!$isCheaper) {
            return $price;
        }

        return $this->createFrom(
            price: $price,
            gross: $regular->discountGross(),
            net: $regular->discountNet(),
            discountGross: $price->discountGross(),
            discountNet: $price->discountNet(),
        );
    }

    /**
     * Returns a new price per unit, e.g. a pallet with 168 rolls per 1 roll, or a pack with 250 g per 100 g:
     * all amounts divided by the unit size and multiplied by the unit per (unrounded).
     * The type becomes 'unit_price' and the unit is set, see PriceInterface::unit().
     *
     * @param PriceInterface $price The price of one sales unit.
     * @param PriceUnitInterface $unit
     * @return PriceInterface
     */
    public function unitPrice(PriceInterface $price, PriceUnitInterface $unit): PriceInterface
    {
        // multiply first to keep the precision:
        $perUnit = fn (NumberInterface $amount): NumberInterface
            => $amount->multiply($unit->per())->divide($unit->size());

        return $this->createFrom(
            price: $price,
            gross: $perUnit($price->gross()),
            net: $perUnit($price->net()),
            discountGross: $price->hasDiscount() ? $perUnit($price->discountGross()) : null,
            discountNet: $price->hasDiscount() ? $perUnit($price->discountNet()) : null,
            percentage: $price->percentage(),
        )->withType('unit_price')->withUnit($unit);
    }

    /**
     * Returns the lowest price that applied in the days before the date, e.g. the lowest price
     * of the last 30 days before a price reduction (EU Omnibus rule), or null if none.
     * The prices are a history: each price applied from its from() date until the next one.
     * Considered are the prices with a from date in the window and the last one before the window
     * (still valid at its start); prices without a from date apply since always. Compared by get().
     *
     * @param array<array-key, PriceInterface> $prices The history, all in the same currency, e.g. filtered by currency and role.
     * @param DateTimeInterface $before Such as the from date of the reduced price.
     * @param int $days
     * @return null|PriceInterface
     * @throws InvalidArgumentException If days is negative.
     */
    public function lowestPrice(array $prices, DateTimeInterface $before, int $days = 30): null|PriceInterface
    {
        if ($days < 0) {
            throw new InvalidArgumentException('Days must not be negative');
        }

        if (empty($prices)) {
            return null;
        }

        $this->ensurePrices($prices);

        $end = DateTimeImmutable::createFromInterface($before);
        $start = $end->modify(sprintf('-%d days', $days));
        $candidates = [];
        $previous = null;
        $startsAtStart = false;

        foreach ($prices as $price) {
            $from = $price->from();

            if ($from !== null && $from >= $end) {
                continue;
            }

            if ($from !== null && $from >= $start) {
                $candidates[] = $price;
                $startsAtStart = $startsAtStart || $from == $start;
                continue;
            }

            // applied before the window, keep the latest one as it was still valid at the start:
            if ($previous === null || ($from !== null && ($previous->from() === null || $from > $previous->from()))) {
                $previous = $price;
            }
        }

        // the previous price did not apply in the window if a price starts at the start:
        if ($previous !== null && !$startsAtStart) {
            $candidates[] = $previous;
        }

        $lowest = null;

        foreach ($candidates as $price) {
            if ($lowest === null || $price->get()->compare($lowest->get()) < 0) {
                $lowest = $price;
            }
        }

        return $lowest;
    }

    /**
     * Returns the effective net, gross and tax amounts per tax such as for an invoice,
     * calculated by the tax breakdown strategy (default: LineTaxBreakdownStrategy).
     * Pass the line prices, not totals, as totals with mixed taxes have no tax.
     *
     * @param LinePricesInterface|array<array-key, PriceInterface> $prices
     * @param null|CurrencyInterface $currency If set, the amounts are rounded to the currency decimals, otherwise unrounded.
     * @param RoundingMode $mode
     * @return TaxBreakdownInterface
     * @throws InvalidArgumentException If no prices are given.
     */
    public function taxBreakdown(
        LinePricesInterface|array $prices,
        null|CurrencyInterface $currency = null,
        RoundingMode $mode = RoundingMode::HalfAwayFromZero,
    ): TaxBreakdownInterface
    {
        if ($prices instanceof LinePricesInterface) {
            $prices = $prices->all();
        }

        return $this->taxBreakdownStrategy->breakdown($prices, $currency, $mode);
    }

    /**
     * Returns the amount split across the prices in proportion to their effective amounts,
     * e.g. a voucher of -20.00 on the cart lines. One price per line with the line tax is returned,
     * keyed like the given prices. The shares add up exactly to the amount.
     * Use taxBreakdown() on the result to get the shares per tax.
     *
     * @param NumberInterface|string|int $amount Such as '-20.00'.
     * @param array<array-key, PriceInterface> $prices The line prices.
     * @param bool $gross If true the amount is gross and split by gross amounts, otherwise net.
     * @param null|CurrencyInterface $currency If set, the shares are rounded to the currency decimals.
     * @param null|NumberInterface|string $step If set, each share is a multiple of the step, e.g. '0.05'
     *     (8.00 on three equal lines: 2.70, 2.65, 2.65). The amount must be a multiple of the step.
     * @param string $type The type of the returned prices.
     * @param RoundingMode $mode
     * @return array<array-key, PriceInterface>
     * @throws InvalidArgumentException If no prices are given, their total is zero, the step is zero
     *     or the amount is not a multiple of the step.
     */
    public function allocate(
        NumberInterface|string|int $amount,
        array $prices,
        bool $gross = true,
        null|CurrencyInterface $currency = null,
        null|NumberInterface|string $step = null,
        string $type = 'discount',
        RoundingMode $mode = RoundingMode::HalfAwayFromZero,
    ): array {
        $amount = $this->toNumber($amount);
        $currencyKey = $this->ensurePrices($prices);

        if ($currency !== null) {
            $this->ensureSameCurrency($currencyKey, $currency->key());
        }

        // the effective amount of each line:
        $bases = [];
        $total = $this->numberFactory->createNumber('0');

        foreach ($prices as $key => $price) {
            $bases[$key] = $gross ? $price->discountGross() : $price->discountNet();
            $total = $total->plus($bases[$key]);
        }

        if ($total->isZero()) {
            throw new InvalidArgumentException('Cannot allocate an amount on prices with a zero total');
        }

        // the shares by the line amounts, adding up exactly to the amount:
        $shares = $amount->allocate(
            ratios: $bases,
            precision: $currency?->decimals(),
            step: $step,
            mode: $mode,
        );

        // create the prices:
        $allocated = [];

        foreach ($prices as $key => $price) {
            $tax = $price->tax();
            $share = $shares[$key];
            $other = $gross ? $this->netFromGross($share, $tax) : $this->grossFromNet($share, $tax);

            if ($currency !== null) {
                $other = $other->round($currency->decimals(), $mode);
            }

            $allocated[$key] = new Price(
                gross: $gross ? $share : $other,
                net: $gross ? $other : $share,
                currencyKey: $currencyKey,
                tax: $tax,
                type: $type,
                usesGross: $gross,
                exchangeRate: $price->exchangeRate(),
                unit: $price->unit(),
            );
        }

        return $allocated;
    }

    /**
     * Returns the amount split across the prices in proportion to their effective amounts, like allocate(),
     * as line prices keyed like the given prices, e.g. a fee of 2.00 on the cart lines, each part with the line tax.
     * The parts add up exactly to the amount.
     *
     * @param NumberInterface|string|int $amount Such as '2.00'.
     * @param LinePricesInterface|array<array-key, PriceInterface> $prices The line prices.
     * @param bool $gross If true the amount is gross and split by gross amounts, otherwise net.
     * @param null|CurrencyInterface $currency If set, the parts are rounded to the currency decimals.
     * @param null|NumberInterface|string $step If set, each part is a multiple of the step, e.g. '0.05'.
     *     The amount must be a multiple of the step.
     * @param string $type The type of the returned prices.
     * @param RoundingMode $mode
     * @return LinePricesInterface
     * @throws InvalidArgumentException If no prices are given, their total is zero, the step is zero
     *     or the amount is not a multiple of the step.
     */
    public function split(
        NumberInterface|string|int $amount,
        LinePricesInterface|array $prices,
        bool $gross = true,
        null|CurrencyInterface $currency = null,
        null|NumberInterface|string $step = null,
        string $type = 'discount',
        RoundingMode $mode = RoundingMode::HalfAwayFromZero,
    ): LinePricesInterface {
        if ($prices instanceof LinePricesInterface) {
            $prices = $prices->all();
        }

        return new LinePrices(prices: $this->allocate(
            amount: $amount,
            prices: $prices,
            gross: $gross,
            currency: $currency,
            step: $step,
            type: $type,
            mode: $mode,
        ));
    }

    /**
     * Returns the rounding difference of the effective amount as a price of type 'rounding' without tax.
     *
     * @param PriceInterface $price
     * @param CurrencyInterface $currency
     * @param RoundingMode $mode
     * @return PriceInterface
     * @throws CurrencyMismatchException
     */
    public function roundingDifference(
        PriceInterface $price,
        CurrencyInterface $currency,
        RoundingMode $mode = RoundingMode::HalfAwayFromZero,
    ): PriceInterface {
        $this->ensureSameCurrency($price->currencyKey(), $currency->key());

        $amount = $price->usesGross() ? $price->discountGross() : $price->discountNet();
        $step = $price->usesGross() ? $currency->roundingGross() : $currency->roundingNet();
        $difference = $this->roundAmount($amount, $step, $currency->decimals(), $mode)->minus($amount);

        return new Price(
            gross: $difference,
            net: $difference,
            currencyKey: $price->currencyKey(),
            type: 'rounding',
            usesGross: $price->usesGross(),
            exchangeRate: $price->exchangeRate(),
            unit: $price->unit(),
        );
    }

    /**
     * Returns the prices as a list, the line prices by their prices.
     *
     * @param array<array-key, PriceInterface|LinePricesInterface> $prices
     * @return array<int, PriceInterface>
     */
    protected function toPriceList(array $prices): array
    {
        $list = [];

        foreach ($prices as $price) {
            if ($price instanceof LinePricesInterface) {
                foreach ($price->all() as $linePrice) {
                    $list[] = $linePrice;
                }

                continue;
            }

            $list[] = $price;
        }

        return $list;
    }

    /**
     * Ensures at least one price and the same currency for all prices.
     * The items are not checked to be a PriceInterface, as the prices always come from code,
     * a wrong item is a bug which the PHP error reveals.
     *
     * @param array<array-key, PriceInterface> $prices
     * @return string The currency key.
     * @psalm-assert non-empty-array<array-key, PriceInterface> $prices
     */
    protected function ensurePrices(array $prices): string
    {
        if (empty($prices)) {
            throw new InvalidArgumentException('At least one price is required');
        }

        $currencyKey = reset($prices)->currencyKey();

        foreach ($prices as $price) {
            $this->ensureSameCurrency($currencyKey, $price->currencyKey());
        }

        return $currencyKey;
    }

    /**
     * Returns the number.
     *
     * @param NumberInterface|string|int $num
     * @return NumberInterface
     */
    protected function toNumber(NumberInterface|string|int $num): NumberInterface
    {
        return $this->numberFactory->createNumber($num);
    }

    /**
     * Returns a new price with the amounts of both prices added or subtracted.
     *
     * @param PriceInterface $price
     * @param PriceInterface $other
     * @param bool $subtract
     * @return PriceInterface
     */
    protected function combine(PriceInterface $price, PriceInterface $other, bool $subtract): PriceInterface
    {
        $this->ensureSameCurrency($price->currencyKey(), $other->currencyKey());

        $calc = fn (NumberInterface $a, NumberInterface $b): NumberInterface
            => $subtract ? $a->minus($b) : $a->plus($b);

        $hasDiscount = $price->hasDiscount() || $other->hasDiscount();

        return $this->createFrom(
            price: $price,
            gross: $calc($price->gross(), $other->gross()),
            net: $calc($price->net(), $other->net()),
            discountGross: $hasDiscount ? $calc($price->discountGross(), $other->discountGross()) : null,
            discountNet: $hasDiscount ? $calc($price->discountNet(), $other->discountNet()) : null,
            tax: $this->combinedTax($price->tax(), $other->tax()),
        )->withExchangeRate(
            $this->isSameExchangeRate($price->exchangeRate(), $other->exchangeRate()) ? $price->exchangeRate() : null
        )->withUnit(
            $this->isSameUnit($price->unit(), $other->unit()) ? $price->unit() : null
        );
    }

    /**
     * Returns the amount rounded to the step if any and to the decimals.
     *
     * @param NumberInterface $amount
     * @param null|NumberInterface $step
     * @param int $decimals
     * @param RoundingMode $mode
     * @return NumberInterface
     */
    protected function roundAmount(
        NumberInterface $amount,
        null|NumberInterface $step,
        int $decimals,
        RoundingMode $mode,
    ): NumberInterface {
        if ($step !== null) {
            $amount = $amount->roundToStep($step, $mode);
        }

        return $amount->round($decimals, $mode);
    }

    /**
     * Returns the tax of two combined prices: the tax if both are the same,
     * otherwise a MixedTax as the sum includes tax but has no single rate.
     *
     * @param TaxInterface $tax
     * @param TaxInterface $other
     * @return TaxInterface
     */
    protected function combinedTax(TaxInterface $tax, TaxInterface $other): TaxInterface
    {
        return $this->isSameTax($tax, $other) ? $tax : new MixedTax();
    }

    /**
     * Ensures the tax is not a MixedTax, as amounts cannot be calculated with it.
     *
     * @param TaxInterface $tax
     * @return void
     */
    protected function ensureNotMixedTax(TaxInterface $tax): void
    {
        if ($tax instanceof MixedTax) {
            throw new InvalidArgumentException(
                'A mixed tax has no rate to calculate with, use the line prices with their taxes'
            );
        }
    }

    /**
     * Returns true if both taxes are the same, otherwise false.
     * Compared by the identity (id and rate), so a stored id '1' and an id 1 are the same tax.
     *
     * @param TaxInterface $tax
     * @param TaxInterface $other
     * @return bool
     */
    protected function isSameTax(TaxInterface $tax, TaxInterface $other): bool
    {
        return $tax->identity() === $other->identity()
            && $tax->hasTaxes() === $other->hasTaxes();
    }

    /**
     * Returns true if both exchange rates are the same (or both null), otherwise false.
     *
     * @param null|ExchangeRateInterface $rate
     * @param null|ExchangeRateInterface $other
     * @return bool
     */
    protected function isSameExchangeRate(null|ExchangeRateInterface $rate, null|ExchangeRateInterface $other): bool
    {
        if ($rate === null || $other === null) {
            return $rate === $other;
        }

        return $rate->from() === $other->from()
            && $rate->to() === $other->to()
            && $rate->rate()->equals($other->rate())
            && $rate->date()?->getTimestamp() === $other->date()?->getTimestamp();
    }

    /**
     * Returns true if both units are the same (or both null), otherwise false.
     *
     * @param null|PriceUnitInterface $unit
     * @param null|PriceUnitInterface $other
     * @return bool
     */
    protected function isSameUnit(null|PriceUnitInterface $unit, null|PriceUnitInterface $other): bool
    {
        if ($unit === null || $other === null) {
            return $unit === $other;
        }

        return $unit->equals($other);
    }

    /**
     * Ensures the same currency.
     *
     * @param string $expected
     * @param string $actual
     * @return void
     */
    protected function ensureSameCurrency(string $expected, string $actual): void
    {
        if ($expected !== $actual) {
            throw new CurrencyMismatchException($expected, $actual);
        }
    }

    /**
     * Returns a new price with the specified amounts and all other fields from the price.
     *
     * @param PriceInterface $price
     * @param NumberInterface $gross
     * @param NumberInterface $net
     * @param null|NumberInterface $discountGross
     * @param null|NumberInterface $discountNet
     * @param null|TaxInterface $tax Null to keep the price tax.
     * @param null|string $currencyKey Null to keep the price currency.
     * @param null|NumberInterface $percentage The discount percentage source, null to drop it.
     * @return PriceInterface
     */
    protected function createFrom(
        PriceInterface $price,
        NumberInterface $gross,
        NumberInterface $net,
        null|NumberInterface $discountGross,
        null|NumberInterface $discountNet,
        null|TaxInterface $tax = null,
        null|string $currencyKey = null,
        null|NumberInterface $percentage = null,
    ): PriceInterface {
        return new Price(
            gross: $gross,
            net: $net,
            currencyKey: $currencyKey ?? $price->currencyKey(),
            discountGross: $discountGross,
            discountNet: $discountNet,
            tax: $tax ?? $price->tax(),
            type: $price->type(),
            usesGross: $price->usesGross(),
            countryKey: $price->countryKey(),
            roleKey: $price->roleKey(),
            quantity: $price->quantity(),
            from: $price->from(),
            to: $price->to(),
            active: $price->active(),
            priority: $price->priority(),
            meta: $price->meta(),
            percentage: $percentage,
            // a new currency drops the old rate, convert() sets the new one:
            exchangeRate: $currencyKey === null || $currencyKey === $price->currencyKey() ? $price->exchangeRate() : null,
            unit: $price->unit(),
        );
    }
}