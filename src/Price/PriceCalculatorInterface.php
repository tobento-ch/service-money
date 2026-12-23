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

use DateTimeInterface;
use RoundingMode;
use Tobento\Service\Money\Currency\CurrencyInterface;
use Tobento\Service\Money\Exception\CurrencyMismatchException;
use Tobento\Service\Money\Exception\ExchangeRateNotFoundException;
use Tobento\Service\Money\Exception\InvalidArgumentException;
use Tobento\Service\Money\Exception\NumberCreateException;
use Tobento\Service\Money\Number\NumberInterface;
use Tobento\Service\Money\Tax\Breakdown\TaxBreakdownInterface;
use Tobento\Service\Money\Tax\TaxInterface;

/**
 * Stateless calculator for prices. All methods return new instances.
 */
interface PriceCalculatorInterface
{
    /**
     * Returns the gross amount from the net amount: net * (100 + rate) / 100.
     *
     * @param NumberInterface $net
     * @param TaxInterface $tax
     * @return NumberInterface
     * @throws InvalidArgumentException If the tax is a MixedTax, as it has no rate.
     */
    public function grossFromNet(NumberInterface $net, TaxInterface $tax): NumberInterface;

    /**
     * Returns the net amount from the gross amount: gross * 100 / (100 + rate).
     *
     * @param NumberInterface $gross
     * @param TaxInterface $tax
     * @return NumberInterface
     * @throws InvalidArgumentException If the tax is a MixedTax, as it has no rate.
     */
    public function netFromGross(NumberInterface $gross, TaxInterface $tax): NumberInterface;

    /**
     * Returns the amount reduced by the percentage: amount - amount * percentage / 100.
     *
     * @param NumberInterface $amount
     * @param NumberInterface $percentage
     * @return NumberInterface
     */
    public function reduceByPercentage(NumberInterface $amount, NumberInterface $percentage): NumberInterface;

    /**
     * Returns a new price with the specified tax. Keeps the gross amounts and recalculates
     * the net amounts, or keeps the net amounts and recalculates the gross amounts.
     *
     * @param PriceInterface $price
     * @param TaxInterface $tax
     * @param bool $keepGross
     * @return PriceInterface
     */
    public function recalculate(PriceInterface $price, TaxInterface $tax, bool $keepGross = true): PriceInterface;

    /**
     * Returns a new price with the discount calculated from the regular amounts.
     * Replaces an existing discount, a zero percentage removes the discount.
     *
     * @param PriceInterface $price
     * @param NumberInterface|string|int $percentage A discount in percent such as 20.
     * @return PriceInterface
     * @throws NumberCreateException
     */
    public function discount(PriceInterface $price, NumberInterface|string|int $percentage): PriceInterface;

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
    public function convert(PriceInterface $price, string $currencyKey): PriceInterface;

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
    ): PriceInterface;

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
    public function add(PriceInterface $price, PriceInterface $other): PriceInterface;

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
    public function sum(PriceInterface|LinePricesInterface ...$prices): PriceInterface;

    /**
     * Returns a new price with the regular and discount amounts of the other price subtracted.
     * The other fields are taken from the first price. The tax is kept if both prices
     * have the same tax, otherwise it is a MixedTax (has tax, but no single rate), a NullTax only if all have no tax.
     *
     * @param PriceInterface $price
     * @param PriceInterface $other
     * @return PriceInterface
     * @throws CurrencyMismatchException
     */
    public function subtract(PriceInterface $price, PriceInterface $other): PriceInterface;

    /**
     * Returns a new price with the regular and discount amounts multiplied, e.g. by the quantity for a line total.
     *
     * @param PriceInterface $price
     * @param NumberInterface|string|int $quantity
     * @return PriceInterface
     * @throws NumberCreateException
     */
    public function multiply(PriceInterface $price, NumberInterface|string|int $quantity): PriceInterface;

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
    public function withRegular(PriceInterface $price, PriceInterface $regular): PriceInterface;

    /**
     * Returns a new price per unit, e.g. a pallet with 168 rolls per 1 roll, or a pack with 250 g per 100 g:
     * all amounts divided by the unit size and multiplied by the unit per (unrounded).
     * The type becomes 'unit_price' and the unit is set, see PriceInterface::unit().
     *
     * @param PriceInterface $price The price of one sales unit.
     * @param PriceUnitInterface $unit
     * @return PriceInterface
     */
    public function unitPrice(PriceInterface $price, PriceUnitInterface $unit): PriceInterface;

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
    public function lowestPrice(array $prices, DateTimeInterface $before, int $days = 30): null|PriceInterface;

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
    ): TaxBreakdownInterface;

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
    ): array;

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
    ): LinePricesInterface;

    /**
     * Returns the rounding difference of the effective amount as a price of type 'rounding' without tax,
     * e.g. 0.02 if a total of 108.13 is rounded to 108.15 by the gross rounding step of the currency.
     * Adding it to the price gives the rounded total.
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
    ): PriceInterface;
}