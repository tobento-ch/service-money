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
 * Immutable: each show...() method returns a new instance.
 * The tax text follows the shown amount: incl. for gross, excl. for net.
 * Net and gross are switched on or off each, both shown e.g. for business customers, the net price first.
 */
class PriceDisplay implements PriceDisplayInterface
{
    /**
     * Create a new PriceDisplay.
     *
     * @param PriceFormatterInterface $formatter Renders the prices.
     * @param bool $net True to show the net prices.
     * @param bool $gross True to show the gross prices, with $net too both are shown.
     * @param bool $currency
     * @param bool $tax
     * @param bool $taxRate
     * @param bool $taxAmount
     * @param bool $taxBreakdown
     * @param bool $taxBreakdownDetailed
     * @param bool $discount
     * @param bool $savings
     * @param bool $savingsAmount
     * @param bool $unitPrice
     * @param string $separator The text between the net and the gross price, e.g. ' / ', an empty string for none.
     */
    public function __construct(
        protected PriceFormatterInterface $formatter,
        protected bool $net = false,
        protected bool $gross = true,
        protected bool $currency = true,
        protected bool $tax = false,
        protected bool $taxRate = false,
        protected bool $taxAmount = false,
        protected bool $taxBreakdown = false,
        protected bool $taxBreakdownDetailed = false,
        protected bool $discount = true,
        protected bool $savings = false,
        protected bool $savingsAmount = false,
        protected bool $unitPrice = false,
        protected string $separator = ' ',
    ) {}

    /**
     * Returns a new instance showing or hiding the net prices. With the gross prices shown too, both are shown,
     * e.g. for business customers: showNet() shows both, showNet()->showGross(false) only the net prices.
     *
     * @param bool $show
     * @return static
     */
    public function showNet(bool $show = true): static
    {
        $new = clone $this;
        $new->net = $show;
        return $new;
    }

    /**
     * Returns a new instance showing or hiding the gross prices (shown by default).
     *
     * @param bool $show
     * @return static
     */
    public function showGross(bool $show = true): static
    {
        $new = clone $this;
        $new->gross = $show;
        return $new;
    }

    /**
     * Returns a new instance showing or hiding the currency.
     *
     * @param bool $show
     * @return static
     */
    public function showCurrency(bool $show = true): static
    {
        $new = clone $this;
        $new->currency = $show;
        return $new;
    }

    /**
     * Returns a new instance showing or hiding the incl. or excl. tax text, with or without the rate.
     *
     * @param bool $show
     * @param bool $withRate
     * @return static
     */
    public function showTax(bool $show = true, bool $withRate = false): static
    {
        $new = clone $this;
        $new->tax = $show;
        $new->taxRate = $withRate;
        return $new;
    }

    /**
     * Returns a new instance showing or hiding the tax amount.
     *
     * @param bool $show
     * @return static
     */
    public function showTaxAmount(bool $show = true): static
    {
        $new = clone $this;
        $new->taxAmount = $show;
        return $new;
    }

    /**
     * Returns a new instance showing or hiding the tax breakdown per rate.
     *
     * @param bool $show
     * @param bool $detailed True for per rate the amount excl. tax, the tax and the amount incl. tax, e.g. on an invoice.
     * @return static
     */
    public function showTaxBreakdown(bool $show = true, bool $detailed = false): static
    {
        $new = clone $this;
        $new->taxBreakdown = $show;
        $new->taxBreakdownDetailed = $detailed;
        return $new;
    }

    /**
     * Returns a new instance showing or hiding the regular price as old price on a discount.
     *
     * @param bool $show
     * @return static
     */
    public function showDiscount(bool $show = true): static
    {
        $new = clone $this;
        $new->discount = $show;
        return $new;
    }

    /**
     * Returns a new instance showing or hiding the savings on a discount, as amount or percentage.
     *
     * @param bool $show
     * @param bool $amount True for the amount, false for the percentage.
     * @return static
     */
    public function showSavings(bool $show = true, bool $amount = false): static
    {
        $new = clone $this;
        $new->savings = $show;
        $new->savingsAmount = $amount;
        return $new;
    }

    /**
     * Returns a new instance showing or hiding the unit price in the views, e.g. "CHF 4.96 / 100 g".
     * render() does not calculate it, but shows the unit of a price that is a unit price already.
     *
     * @param bool $show
     * @return static
     */
    public function showUnitPrice(bool $show = true): static
    {
        $new = clone $this;
        $new->unitPrice = $show;
        return $new;
    }

    /**
     * Returns a new instance with the specified text between the net and the gross price, e.g. ' / ',
     * in a span with the class 'price-separator', an empty string for none.
     *
     * @param string $separator
     * @return static
     */
    public function withSeparator(string $separator): static
    {
        $new = clone $this;
        $new->separator = $separator;
        return $new;
    }

    /**
     * Returns true if the net prices are shown, otherwise false.
     *
     * @return bool
     */
    public function showsNet(): bool
    {
        return $this->net;
    }

    /**
     * Returns true if the gross prices are shown, otherwise false.
     *
     * @return bool
     */
    public function showsGross(): bool
    {
        return $this->gross;
    }

    /**
     * Returns true if the currency is shown, otherwise false.
     *
     * @return bool
     */
    public function showsCurrency(): bool
    {
        return $this->currency;
    }

    /**
     * Returns true if the incl. or excl. tax text is shown, e.g. "incl. MWST", otherwise false.
     *
     * @return bool
     */
    public function showsTax(): bool
    {
        return $this->tax;
    }

    /**
     * Returns true if the tax rate is shown with the tax text, e.g. "incl. 8.1% MWST", otherwise false.
     *
     * @return bool
     */
    public function showsTaxRate(): bool
    {
        return $this->taxRate;
    }

    /**
     * Returns true if the tax amount is shown, otherwise false.
     *
     * @return bool
     */
    public function showsTaxAmount(): bool
    {
        return $this->taxAmount;
    }

    /**
     * Returns true if the tax breakdown per rate is shown, e.g. under the cart total, otherwise false.
     *
     * @return bool
     */
    public function showsTaxBreakdown(): bool
    {
        return $this->taxBreakdown;
    }

    /**
     * Returns true if the tax breakdown is shown detailed, per rate the amount excl. tax, the tax and the amount
     * incl. tax, e.g. on an invoice with several rates, otherwise false (one row per rate with its tax amount).
     *
     * @return bool
     */
    public function showsDetailedTaxBreakdown(): bool
    {
        return $this->taxBreakdownDetailed;
    }

    /**
     * Returns true if the regular price is shown as old price on a discount, otherwise false.
     *
     * @return bool
     */
    public function showsDiscount(): bool
    {
        return $this->discount;
    }

    /**
     * Returns true if the savings are shown on a discount, otherwise false.
     *
     * @return bool
     */
    public function showsSavings(): bool
    {
        return $this->savings;
    }

    /**
     * Returns true if the savings are shown as amount, false as percentage.
     *
     * @return bool
     */
    public function showsSavingsAmount(): bool
    {
        return $this->savingsAmount;
    }

    /**
     * Returns true if the views show the unit price, e.g. "CHF 4.96 / 100 g", otherwise false.
     *
     * @return bool
     */
    public function showsUnitPrice(): bool
    {
        return $this->unitPrice;
    }

    /**
     * Returns the text between the net and the gross price.
     *
     * @return string
     */
    public function separator(): string
    {
        return $this->separator;
    }

    /**
     * Returns the price rendered as html by the settings: old price, price, unit, savings, tax text and tax amount.
     * With net and gross shown both, the net price first, best with the tax text shown.
     * Each price is wrapped in a span with the class 'price price-net' or 'price price-gross',
     * so css decides if they are shown below each other, plus 'price-negative' if its shown amount is negative,
     * e.g. a voucher, and from the formatter the attributes data-price-type with the price type,
     * e.g. 'unit_price', and data-price-currency with the currency key, e.g. 'CHF'.
     *
     * @param PriceInterface $price
     * @param NumberInterface|string|int $quantity Multiplies the savings amount, e.g. for a line total.
     * @return string
     * @throws LogicException If neither the net nor the gross prices are shown.
     */
    public function render(PriceInterface $price, NumberInterface|string|int $quantity = 1): string
    {
        // checked here, not by showNet() and showGross(), so both can be switched in any order:
        if (!$this->net && !$this->gross) {
            throw new LogicException('Price display shows neither net nor gross prices');
        }

        $amounts = array_keys(array_filter(['net' => $this->net, 'gross' => $this->gross]));

        // the separator in its own span, so css may hide it, e.g. if the prices are shown below each other:
        $separator = $this->separator === ''
            ? ''
            : '<span class="price-separator">'.htmlspecialchars($this->separator, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8').'</span>';

        return implode($separator, array_map(
            fn (string $amount): string => $this->renderPrice($price, $quantity, $amount),
            $amounts,
        ));
    }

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
    public function renderAmount(NumberInterface $amount, string $currencyKey, bool $plain = false): string
    {
        return $this->formatter
            ->currency($this->showsCurrency())
            ->amount(amount: $amount, currencyKey: $currencyKey, plain: $plain)
            ->render();
    }

    /**
     * Returns the price rendered for the specified amount.
     *
     * @param PriceInterface $price
     * @param NumberInterface|string|int $quantity
     * @param string $amount 'net' or 'gross'.
     * @return string
     */
    protected function renderPrice(PriceInterface $price, NumberInterface|string|int $quantity, string $amount): string
    {
        $formatter = $this->formatter->price($price)->currency($this->currency);

        if ($this->discount) {
            $formatter = $formatter->old($amount);
        }

        // the price highlighted (class price-discount) only with the old price next to it,
        // unit() adds nothing if the price is no unit price:
        $formatter = $formatter->get($amount, discount: $this->discount)->unit();

        if ($this->savings) {
            $formatter = $formatter->savings(amount: $this->savingsAmount, quantity: $quantity);
        }

        if ($this->tax) {
            $formatter = $formatter->tax(withRate: $this->taxRate, amount: $amount);
        }

        if ($this->taxAmount) {
            $formatter = $formatter->taxAmount();
        }

        return $formatter->wrap(attributes: $this->wrapAttributes($price, $amount))->render();
    }

    /**
     * Returns the attributes of the element wrapping a price, e.g. to add a class when extending.
     *
     * @param PriceInterface $price
     * @param string $amount 'net' or 'gross'.
     * @return array<array-key, mixed>
     */
    protected function wrapAttributes(PriceInterface $price, string $amount): array
    {
        $classes = ['price', 'price-'.$amount];

        // the shown amount, e.g. a negative voucher:
        $shown = $amount === 'net' ? $price->discountNet() : $price->discountGross();

        if ($shown->isNegative()) {
            $classes[] = 'price-negative';
        }

        return ['class' => $classes];
    }
}