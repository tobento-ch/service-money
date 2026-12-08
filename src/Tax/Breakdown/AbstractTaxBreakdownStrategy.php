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

namespace Tobento\Service\Money\Tax\Breakdown;

use RoundingMode;
use Tobento\Service\Money\Currency\CurrencyInterface;
use Tobento\Service\Money\Exception\CurrencyMismatchException;
use Tobento\Service\Money\Exception\InvalidArgumentException;
use Tobento\Service\Money\Number\Number;
use Tobento\Service\Money\Number\NumberInterface;
use Tobento\Service\Money\Price\PriceInterface;
use Tobento\Service\Money\Tax\MixedTax;
use Tobento\Service\Money\Tax\TaxInterface;

/**
 * Groups the prices per tax and checks the currencies; the subclasses calculate the net and gross per tax.
 * Combined taxes are split into one item per component, the component taxes add up exactly to the tax.
 */
abstract class AbstractTaxBreakdownStrategy implements TaxBreakdownStrategyInterface
{
    /**
     * Returns the tax breakdown of the prices (the effective amounts, i.e. with discount).
     *
     * @param array<array-key, PriceInterface> $prices The line prices, not totals.
     * @param null|CurrencyInterface $currency If set, the amounts are rounded to the currency decimals, otherwise unrounded.
     * @param RoundingMode $mode
     * @return TaxBreakdownInterface
     * @throws InvalidArgumentException If no prices are given.
     */
    public function breakdown(
        array $prices,
        null|CurrencyInterface $currency = null,
        RoundingMode $mode = RoundingMode::HalfAwayFromZero,
    ): TaxBreakdownInterface {
        $currencyKey = $this->ensurePrices($prices, $currency);
        $items = [];

        foreach ($this->group($prices) as [$tax, $net, $gross]) {
            [$net, $gross] = $this->amounts($tax, $net, $gross, $currency, $mode);

            foreach ($this->createItems($tax, $net, $gross, $currency, $mode) as $item) {
                $items[] = $item;
            }
        }

        return new TaxBreakdown($currencyKey, ...$items);
    }

    /**
     * Returns the net and gross for one tax from the summed effective net and gross amounts (unrounded),
     * rounded if a currency is given.
     *
     * @param TaxInterface $tax
     * @param NumberInterface $net
     * @param NumberInterface $gross
     * @param null|CurrencyInterface $currency Null for unrounded amounts.
     * @param RoundingMode $mode
     * @return array{0: NumberInterface, 1: NumberInterface} The net and gross.
     */
    abstract protected function amounts(
        TaxInterface $tax,
        NumberInterface $net,
        NumberInterface $gross,
        null|CurrencyInterface $currency,
        RoundingMode $mode,
    ): array;

    /**
     * Returns the items for one tax: one item, or one per tax of a tax made of taxes.
     * Each tax is calculated on its taxable amount (TaxInterface::taxableAmount(), e.g. a compound tax
     * on the net plus the previous taxes) and rounded; the last tax gets the rest, so they add up
     * exactly to gross minus net.
     *
     * @param TaxInterface $tax
     * @param NumberInterface $net
     * @param NumberInterface $gross
     * @param null|CurrencyInterface $currency
     * @param RoundingMode $mode
     * @return array<int, TaxBreakdownItemInterface>
     */
    protected function createItems(
        TaxInterface $tax,
        NumberInterface $net,
        NumberInterface $gross,
        null|CurrencyInterface $currency,
        RoundingMode $mode,
    ): array {
        if (!$tax->hasTaxes()) {
            return [new TaxBreakdownItem(tax: $tax, net: $net, gross: $gross)];
        }

        $total = $gross->minus($net);
        $taxes = array_values($tax->taxes()->all());
        $last = count($taxes) - 1;
        $sum = new Number('0');
        $items = [];

        foreach ($taxes as $index => $single) {
            // the tax decides what each of its taxes is calculated on:
            $base = $tax->taxableAmount($single, $net, $sum);

            $amount = $index === $last
                ? $total->minus($sum)
                : $this->round($this->taxFromNet($base, $single), $currency, $mode);

            $items[] = new TaxBreakdownItem(tax: $single, net: $base, gross: $base->plus($amount), parent: $tax);
            $sum = $sum->plus($amount);
        }

        return $items;
    }

    /**
     * Returns the effective net and gross amounts summed per tax identity (id and rate).
     *
     * @param array<array-key, PriceInterface> $prices
     * @return array<string, array{0: TaxInterface, 1: NumberInterface, 2: NumberInterface}>
     */
    protected function group(array $prices): array
    {
        $groups = [];

        foreach ($prices as $price) {
            $key = $price->tax()->identity();

            if (!isset($groups[$key])) {
                $groups[$key] = [$price->tax(), $price->discountNet(), $price->discountGross()];
                continue;
            }

            $groups[$key][1] = $groups[$key][1]->plus($price->discountNet());
            $groups[$key][2] = $groups[$key][2]->plus($price->discountGross());
        }

        return $groups;
    }

    /**
     * Returns the amount rounded to the currency decimals, or unrounded if no currency.
     *
     * @param NumberInterface $amount
     * @param null|CurrencyInterface $currency
     * @param RoundingMode $mode
     * @return NumberInterface
     */
    protected function round(NumberInterface $amount, null|CurrencyInterface $currency, RoundingMode $mode): NumberInterface
    {
        return $currency === null ? $amount : $amount->round($currency->decimals(), $mode);
    }

    /**
     * Returns the tax amount from the net amount: net * rate / 100.
     *
     * @param NumberInterface $net
     * @param TaxInterface $tax
     * @return NumberInterface
     */
    protected function taxFromNet(NumberInterface $net, TaxInterface $tax): NumberInterface
    {
        return $tax->rate()->isZero() ? new Number('0') : $net->multiply($tax->rate())->divide('100');
    }

    /**
     * Returns the tax amount from the gross amount: gross * rate / (100 + rate).
     *
     * @param NumberInterface $gross
     * @param TaxInterface $tax
     * @return NumberInterface
     */
    protected function taxFromGross(NumberInterface $gross, TaxInterface $tax): NumberInterface
    {
        return $tax->rate()->isZero() ? new Number('0') : $gross->multiply($tax->rate())->divide($tax->rate()->plus('100'));
    }

    /**
     * Ensures at least one price, no sum with mixed taxes and the same currency for all prices and the currency.
     * The items are not checked to be a PriceInterface, as the prices always come from code,
     * a wrong item is a bug which the PHP error reveals.
     *
     * @param array<array-key, PriceInterface> $prices
     * @param null|CurrencyInterface $currency
     * @return string The currency key.
     */
    protected function ensurePrices(array $prices, null|CurrencyInterface $currency): string
    {
        if (empty($prices)) {
            throw new InvalidArgumentException('At least one price is required');
        }

        $currencyKey = reset($prices)->currencyKey();

        foreach ($prices as $price) {
            if ($price->currencyKey() !== $currencyKey) {
                throw new CurrencyMismatchException($currencyKey, $price->currencyKey());
            }

            // a sum with mixed taxes has no rate, the breakdown needs the line prices:
            if ($price->tax() instanceof MixedTax) {
                throw new InvalidArgumentException('Tax breakdown requires the line prices, not a sum with mixed taxes');
            }
        }

        if ($currency !== null && $currency->key() !== $currencyKey) {
            throw new CurrencyMismatchException($currencyKey, $currency->key());
        }

        return $currencyKey;
    }
}