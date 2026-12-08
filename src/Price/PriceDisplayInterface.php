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

use Tobento\Service\Money\Exception\LogicException;
use Tobento\Service\Money\Number\NumberInterface;

/**
 * How prices are shown everywhere, e.g. in a shop: product pages and lists, cart, checkout and emails.
 * One instance for the app, so all show prices the same way, e.g. net prices for business customers.
 * Immutable: each show...() method returns a new instance, e.g. for a view showing the tax in the column headings.
 */
interface PriceDisplayInterface
{
    /**
     * Returns a new instance showing or hiding the net prices. With the gross prices shown too, both are shown,
     * e.g. for business customers: showNet() shows both, showNet()->showGross(false) only the net prices.
     *
     * @param bool $show
     * @return static
     */
    public function showNet(bool $show = true): static;

    /**
     * Returns a new instance showing or hiding the gross prices (shown by default).
     *
     * @param bool $show
     * @return static
     */
    public function showGross(bool $show = true): static;

    /**
     * Returns a new instance showing or hiding the currency.
     *
     * @param bool $show
     * @return static
     */
    public function showCurrency(bool $show = true): static;

    /**
     * Returns a new instance showing or hiding the incl. or excl. tax text, with or without the rate,
     * e.g. hidden in a table with the tax in the column headings.
     *
     * @param bool $show
     * @param bool $withRate
     * @return static
     */
    public function showTax(bool $show = true, bool $withRate = false): static;

    /**
     * Returns a new instance showing or hiding the tax amount.
     *
     * @param bool $show
     * @return static
     */
    public function showTaxAmount(bool $show = true): static;

    /**
     * Returns a new instance showing or hiding the tax breakdown per rate.
     *
     * @param bool $show
     * @param bool $detailed True for per rate the amount excl. tax, the tax and the amount incl. tax, e.g. on an invoice.
     * @return static
     */
    public function showTaxBreakdown(bool $show = true, bool $detailed = false): static;

    /**
     * Returns a new instance showing or hiding the regular price as old price on a discount,
     * e.g. hidden for the totals.
     *
     * @param bool $show
     * @return static
     */
    public function showDiscount(bool $show = true): static;

    /**
     * Returns a new instance showing or hiding the savings on a discount, as amount or percentage.
     *
     * @param bool $show
     * @param bool $amount True for the amount, false for the percentage.
     * @return static
     */
    public function showSavings(bool $show = true, bool $amount = false): static;

    /**
     * Returns a new instance showing or hiding the unit price in the views, e.g. "CHF 4.96 / 100 g".
     * render() does not calculate it, but shows the unit of a price that is a unit price already.
     *
     * @param bool $show
     * @return static
     */
    public function showUnitPrice(bool $show = true): static;

    /**
     * Returns a new instance with the specified text between the net and the gross price, e.g. ' / ',
     * in a span with the class 'price-separator', an empty string for none.
     *
     * @param string $separator
     * @return static
     */
    public function withSeparator(string $separator): static;

    /**
     * Returns true if the net prices are shown, otherwise false.
     *
     * @return bool
     */
    public function showsNet(): bool;

    /**
     * Returns true if the gross prices are shown, otherwise false.
     *
     * @return bool
     */
    public function showsGross(): bool;

    /**
     * Returns true if the currency is shown, otherwise false.
     *
     * @return bool
     */
    public function showsCurrency(): bool;

    /**
     * Returns true if the incl. or excl. tax text is shown, e.g. "incl. MWST", otherwise false.
     *
     * @return bool
     */
    public function showsTax(): bool;

    /**
     * Returns true if the tax rate is shown with the tax text, e.g. "incl. 8.1% MWST", otherwise false.
     *
     * @return bool
     */
    public function showsTaxRate(): bool;

    /**
     * Returns true if the tax amount is shown, otherwise false.
     *
     * @return bool
     */
    public function showsTaxAmount(): bool;

    /**
     * Returns true if the tax breakdown per rate is shown, e.g. under the cart total, otherwise false.
     *
     * @return bool
     */
    public function showsTaxBreakdown(): bool;

    /**
     * Returns true if the tax breakdown is shown detailed, per rate the amount excl. tax, the tax and the amount
     * incl. tax, e.g. on an invoice with several rates, otherwise false (one row per rate with its tax amount).
     *
     * @return bool
     */
    public function showsDetailedTaxBreakdown(): bool;

    /**
     * Returns true if the regular price is shown as old price on a discount, otherwise false.
     *
     * @return bool
     */
    public function showsDiscount(): bool;

    /**
     * Returns true if the savings are shown on a discount, otherwise false.
     *
     * @return bool
     */
    public function showsSavings(): bool;

    /**
     * Returns true if the savings are shown as amount, false as percentage.
     *
     * @return bool
     */
    public function showsSavingsAmount(): bool;

    /**
     * Returns true if the views show the unit price, e.g. "CHF 4.96 / 100 g", otherwise false.
     *
     * @return bool
     */
    public function showsUnitPrice(): bool;

    /**
     * Returns the text between the net and the gross price.
     *
     * @return string
     */
    public function separator(): string;

    /**
     * Returns the price rendered as html by the settings, with net and gross shown both, the net price first.
     * Each price is wrapped in a span with the class 'price price-net' or 'price price-gross',
     * plus 'price-negative' if its shown amount is negative, and from the formatter the attributes
     * data-price-type with the price type and data-price-currency with the currency key.
     *
     * @param PriceInterface $price
     * @param NumberInterface|string|int $quantity Multiplies the savings amount, e.g. for a line total.
     * @return string
     * @throws LogicException If neither the net nor the gross prices are shown.
     */
    public function render(PriceInterface $price, NumberInterface|string|int $quantity = 1): string;

    /**
     * Returns an amount which is no price, e.g. a tax amount of a tax breakdown or a surcharge, formatted by the
     * currency as element with class price-amount or as escaped plain text, with the currency symbol if shown.
     * It is rounded to the currency decimals only, not by a rounding step, and shown once whatever net and gross.
     *
     * @param NumberInterface $amount
     * @param string $currencyKey
     * @param bool $plain True for escaped plain text without elements, e.g. in an option element.
     * @return string
     */
    public function renderAmount(NumberInterface $amount, string $currencyKey, bool $plain = false): string;
}