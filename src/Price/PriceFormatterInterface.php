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

use Stringable;
use Tobento\Service\Money\Exception\InvalidArgumentException;
use Tobento\Service\Money\Exception\LogicException;
use Tobento\Service\Money\Number\NumberInterface;

/**
 * Immutable HTML price formatter. Every method returns a new instance, the output is rendered by __toString().
 *
 * echo $formatter->price($price)->wrap(['class' => 'price'])->get()->old()->savings()->tax();
 */
interface PriceFormatterInterface extends Stringable
{
    /**
     * Returns a new instance for the specified price with an empty output.
     *
     * @param PriceInterface $price
     * @return static
     */
    public function price(PriceInterface $price): static;

    /**
     * Returns a new instance with the specified messages merged, already translated:
     * inclTax, exclTax, inclTaxRate and exclTaxRate (with :rate, the number only such as 8.1),
     * savingsPercentage (with :percentage), savingsAmount (with :amount), unit (with :unit)
     * and taxAmount (with :amount).
     *
     * @param array<string, string> $messages
     * @return static
     */
    public function withMessages(array $messages): static;

    /**
     * Returns a new instance wrapping the whole output in the element.
     * The element gets the attributes data-price-type with the price type, e.g. "unit_price",
     * and data-price-currency with the currency key of the price, e.g. "CHF", unless the attributes contain them.
     *
     * @param array<array-key, mixed> $attributes Such as ['class' => 'price']. The values are escaped,
     *        the names must not contain whitespace, quotes, >, / or =. A value null or true, or a name
     *        without a key such as ['hidden'], gives the name only, false skips it. A class array is joined,
     *        another array is JSON encoded, other values than strings, numbers and Stringable are skipped.
     * @param string $element
     * @return static
     * @throws InvalidArgumentException If the element or an attribute name is invalid.
     */
    public function wrap(array $attributes = [], string $element = 'span'): static;

    /**
     * Returns a new instance showing or hiding the currency symbol for the following parts.
     *
     * @param bool $show
     * @return static
     */
    public function currency(bool $show = true): static;

    /**
     * Adds the effective price (discount if any, otherwise regular), class price-discount or price-regular.
     * With discount false always class price-regular, e.g. if the old price is not shown, so the price is not
     * highlighted without the old price next to it.
     *
     * @param null|string $amount Null for usesGross(), otherwise 'gross' or 'net'.
     * @param bool $discount False for class price-regular also on a discount.
     * @return static
     * @throws LogicException If no price is set, call price() first.
     */
    public function get(null|string $amount = null, bool $discount = true): static;

    /**
     * Adds the regular price as old price if the price has a discount, class price-old.
     * With a regular price given, e.g. the lowest price of the last 30 days (PriceCalculator::lowestPrice()),
     * its effective amount is shown instead, only if it is higher than the effective amount of the price.
     * A regular price in another currency is ignored, as it is not comparable.
     *
     * @param null|string $amount Null for usesGross(), otherwise 'gross' or 'net'.
     * @param null|PriceInterface $regular The price to show as old price instead of the regular amount.
     * @return static
     * @throws LogicException If no price is set, call price() first.
     */
    public function old(null|string $amount = null, null|PriceInterface $regular = null): static;

    /**
     * Adds the regular price, class price-regular.
     *
     * @param null|string $amount Null for usesGross(), otherwise 'gross' or 'net'.
     * @return static
     * @throws LogicException If no price is set, call price() first.
     */
    public function regular(null|string $amount = null): static;

    /**
     * Adds the discount price (regular if none), class price-discount.
     *
     * @param null|string $amount Null for usesGross(), otherwise 'gross' or 'net'.
     * @return static
     * @throws LogicException If no price is set, call price() first.
     */
    public function discount(null|string $amount = null): static;

    /**
     * Adds the savings if the price has a discount, as percentage or amount, class price-savings.
     *
     * @param bool $amount True for the amount, false for the percentage.
     * @param NumberInterface|string|int $quantity Multiplies the savings amount, e.g. for price breaks.
     * @return static
     * @throws LogicException If no price is set, call price() first.
     */
    public function savings(bool $amount = false, NumberInterface|string|int $quantity = 1): static;

    /**
     * Adds the unit of a unit price, e.g. "/ Rolle" (per 1) or "/ 100 g", class price-unit.
     * Adds nothing if the price has no unit, see PriceCalculator::unitPrice().
     *
     * @return static
     * @throws LogicException If no price is set, call price() first.
     */
    public function unit(): static;

    /**
     * Adds the incl. (gross) or excl. (net) tax message, class price-tax. Nothing for a price without tax.
     * The rate is not shown for a sum with mixed rates (MixedTax).
     *
     * @param bool $withRate
     * @param null|string $amount Null for usesGross(), otherwise 'gross' or 'net', as the shown amount.
     * @return static
     * @throws LogicException If no price is set, call price() first.
     */
    public function tax(bool $withRate = false, null|string $amount = null): static;

    /**
     * Adds the tax amount of the effective price if the price has a tax, class price-tax-amount,
     * with the message taxAmount, e.g. 'VAT :amount'.
     *
     * @return static
     * @throws LogicException If no price is set, call price() first.
     */
    public function taxAmount(): static;

    /**
     * Adds the effective price as escaped plain text without elements, e.g. "CHF 1'234.50".
     *
     * @param null|string $amount Null for usesGross(), otherwise 'gross' or 'net'.
     * @return static
     * @throws LogicException If no price is set, call price() first.
     */
    public function raw(null|string $amount = null): static;

    /**
     * Adds an amount which is no price, e.g. a tax amount of a tax breakdown or a surcharge, formatted by the
     * currency as element with class price-amount or as escaped plain text. It is rounded to the currency decimals
     * only, not by a rounding step. Needs no price, an unknown currency has 2 decimals and the key as symbol.
     *
     * @param NumberInterface $amount
     * @param string $currencyKey
     * @param bool $plain True for escaped plain text without elements, e.g. in an option element.
     * @return static
     */
    public function amount(NumberInterface $amount, string $currencyKey, bool $plain = false): static;

    /**
     * Returns the rendered output.
     *
     * @return string
     */
    public function render(): string;
}