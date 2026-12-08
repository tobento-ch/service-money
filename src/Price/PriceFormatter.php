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

use RoundingMode;
use Stringable;
use Tobento\Service\Money\Currency\Currencies;
use Tobento\Service\Money\Currency\CurrenciesInterface;
use Tobento\Service\Money\Currency\Currency;
use Tobento\Service\Money\Currency\CurrencyFormatter;
use Tobento\Service\Money\Currency\CurrencyFormatterInterface;
use Tobento\Service\Money\Currency\CurrencyInterface;
use Tobento\Service\Money\Exception\InvalidArgumentException;
use Tobento\Service\Money\Exception\LogicException;
use Tobento\Service\Money\Number\Number;
use Tobento\Service\Money\Number\NumberInterface;
use Tobento\Service\Money\Tax\MixedTax;

/**
 * Immutable HTML price formatter. Every method returns a new instance, the output is rendered by __toString().
 * Amounts are rounded for display by the currency: gross amounts by the gross rounding step,
 * net amounts by the net rounding step, both to the currency decimals.
 */
class PriceFormatter implements PriceFormatterInterface
{
    /**
     * The default messages.
     */
    public const MESSAGES = [
        'inclTax' => 'incl. tax',
        'inclTaxRate' => 'incl. :rate% tax',
        'exclTax' => 'excl. tax',
        'exclTaxRate' => 'excl. :rate% tax',
        'savingsPercentage' => '-:percentage%',
        'savingsAmount' => '-:amount',
        'unit' => '/ :unit',
        'taxAmount' => ':amount',
    ];

    /**
     * @var array<string, string>
     */
    protected array $messages;

    /**
     * @var null|PriceInterface
     */
    protected null|PriceInterface $price = null;

    /**
     * @var array<int, string>
     */
    protected array $parts = [];

    /**
     * @var null|array{0: string, 1: array<array-key, mixed>}
     */
    protected null|array $wrap = null;

    /**
     * @var bool
     */
    protected bool $showCurrency = true;

    /**
     * Create a new PriceFormatter.
     *
     * @param CurrenciesInterface $currencies Used to find the currency of the price. Unknown currencies
     *                                        are formatted with 2 decimals and the key as symbol.
     * @param CurrencyFormatterInterface $currencyFormatter
     * @param array<string, string> $messages Translated messages, merged with the defaults.
     * @param RoundingMode $mode
     */
    public function __construct(
        protected CurrenciesInterface $currencies = new Currencies(),
        protected CurrencyFormatterInterface $currencyFormatter = new CurrencyFormatter(),
        array $messages = [],
        protected RoundingMode $mode = RoundingMode::HalfAwayFromZero,
    ) {
        $this->messages = array_merge(static::MESSAGES, $messages);
    }

    /**
     * Returns a new instance for the specified price with an empty output.
     *
     * @param PriceInterface $price
     * @return static
     */
    public function price(PriceInterface $price): static
    {
        $new = clone $this;
        $new->price = $price;
        $new->parts = [];
        $new->wrap = null;
        $new->showCurrency = true;
        return $new;
    }

    /**
     * Returns a new instance with the specified messages merged, already translated.
     *
     * @param array<string, string> $messages
     * @return static
     */
    public function withMessages(array $messages): static
    {
        $new = clone $this;
        $new->messages = array_merge($this->messages, $messages);
        return $new;
    }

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
    public function wrap(array $attributes = [], string $element = 'span'): static
    {
        if (!preg_match('/^[a-z][a-z0-9-]*$/', $element)) {
            throw new InvalidArgumentException(sprintf('Invalid element name [%s]', $element));
        }

        foreach ($attributes as $key => $value) {
            // a name without a key, e.g. ['hidden']:
            $name = is_int($key) ? $value : $key;

            // an attribute name must not contain whitespace, quotes, >, /, = or control characters:
            if (!is_string($name) || !preg_match('/^[^\s"\'>\/=\x00-\x1F\x7F]+$/u', $name)) {
                throw new InvalidArgumentException(sprintf('Invalid attribute name [%s]', is_string($name) ? $name : get_debug_type($name)));
            }
        }

        $new = clone $this;
        $new->wrap = [$element, $attributes];
        return $new;
    }

    /**
     * Returns a new instance showing or hiding the currency symbol for the following parts.
     *
     * @param bool $show
     * @return static
     */
    public function currency(bool $show = true): static
    {
        $new = clone $this;
        $new->showCurrency = $show;
        return $new;
    }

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
    public function get(null|string $amount = null, bool $discount = true): static
    {
        $price = $this->ensurePrice();
        $gross = $this->isGross($amount);
        $value = $gross ? $price->discountGross() : $price->discountNet();

        return $this->withPart($this->amountHtml($value, $gross, $discount && $price->hasDiscount() ? 'price-discount' : 'price-regular'));
    }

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
    public function old(null|string $amount = null, null|PriceInterface $regular = null): static
    {
        $price = $this->ensurePrice();
        $gross = $this->isGross($amount);

        if ($regular !== null) {
            // not comparable, e.g. a history price from before a currency change:
            if ($regular->currencyKey() !== $price->currencyKey()) {
                return clone $this;
            }

            $old = $gross ? $regular->discountGross() : $regular->discountNet();
            $current = $gross ? $price->discountGross() : $price->discountNet();
            $currency = $this->currencyOf($price);

            // compared as shown, so no old price equal to the current one, e.g. 8.65 and 8.648:
            if ($this->roundForDisplay($old, $gross, $currency)->compare($this->roundForDisplay($current, $gross, $currency)) <= 0) {
                return clone $this;
            }

            return $this->withPart($this->amountHtml($old, $gross, 'price-old'));
        }

        if (!$price->hasDiscount()) {
            return clone $this;
        }

        return $this->withPart($this->amountHtml($gross ? $price->gross() : $price->net(), $gross, 'price-old'));
    }

    /**
     * Adds the regular price, class price-regular.
     *
     * @param null|string $amount Null for usesGross(), otherwise 'gross' or 'net'.
     * @return static
     * @throws LogicException If no price is set, call price() first.
     */
    public function regular(null|string $amount = null): static
    {
        $price = $this->ensurePrice();
        $gross = $this->isGross($amount);

        return $this->withPart($this->amountHtml($gross ? $price->gross() : $price->net(), $gross, 'price-regular'));
    }

    /**
     * Adds the discount price (regular if none), class price-discount.
     *
     * @param null|string $amount Null for usesGross(), otherwise 'gross' or 'net'.
     * @return static
     * @throws LogicException If no price is set, call price() first.
     */
    public function discount(null|string $amount = null): static
    {
        $price = $this->ensurePrice();
        $gross = $this->isGross($amount);

        return $this->withPart(
            $this->amountHtml($gross ? $price->discountGross() : $price->discountNet(), $gross, 'price-discount')
        );
    }

    /**
     * Adds the savings if the price has a discount, as percentage or amount, class price-savings.
     *
     * @param bool $amount True for the amount, false for the percentage.
     * @param NumberInterface|string|int $quantity Multiplies the savings amount, e.g. for price breaks.
     * @return static
     * @throws LogicException If no price is set, call price() first.
     */
    public function savings(bool $amount = false, NumberInterface|string|int $quantity = 1): static
    {
        $price = $this->ensurePrice();

        if (!$price->hasDiscount()) {
            return clone $this;
        }

        if (!$amount) {
            $percentage = $price->discountPercentage()->round(0, $this->mode)->value();
            $text = $this->message('savingsPercentage', [':percentage' => $this->esc($percentage)]);

            return $this->withPart($this->element('span', ['class' => 'price-savings'], $text));
        }

        $quantity = $quantity instanceof NumberInterface ? $quantity : new Number($quantity);
        $savings = $price->savings()->multiply($quantity);
        $text = $this->message('savingsAmount', [':amount' => $this->formatAmount($savings, $price->usesGross(), html: true)]);

        return $this->withPart($this->element('span', ['class' => 'price-savings'], $text));
    }

    /**
     * Adds the unit of a unit price, e.g. "/ Rolle" (per 1) or "/ 100 g", class price-unit.
     * Adds nothing if the price has no unit, see PriceCalculator::unitPrice().
     *
     * @return static
     * @throws LogicException If no price is set, call price() first.
     */
    public function unit(): static
    {
        $unit = $this->ensurePrice()->unit();

        if ($unit === null) {
            return clone $this;
        }

        $text = $unit->per()->equals('1')
            ? $unit->label()
            : trim($this->trimZeros($unit->per()->value()).' '.$unit->label());

        return $this->withPart(
            $this->element('span', ['class' => 'price-unit'], $this->message('unit', [':unit' => $this->esc($text)]))
        );
    }

    /**
     * Returns the number value without trailing decimal zeros, e.g. '100.00' as '100'.
     *
     * @param string $value
     * @return string
     */
    protected function trimZeros(string $value): string
    {
        return str_contains($value, '.') ? rtrim(rtrim($value, '0'), '.') : $value;
    }

    /**
     * Adds the incl. (gross) or excl. (net) tax message, class price-tax. Nothing for a price without tax.
     * With the rate, the message inclTaxRate or exclTaxRate is used, not for a sum with mixed rates (MixedTax).
     *
     * @param bool $withRate
     * @param null|string $amount Null for usesGross(), otherwise 'gross' or 'net', as the shown amount.
     * @return static
     * @throws LogicException If no price is set, call price() first.
     */
    public function tax(bool $withRate = false, null|string $amount = null): static
    {
        $price = $this->ensurePrice();

        if (!$price->hasTax()) {
            return clone $this;
        }

        $key = $this->isGross($amount) ? 'inclTax' : 'exclTax';

        // the rate only if shown and not mixed rates, its message decides the spacing and the percent sign:
        $text = $withRate && !$price->tax() instanceof MixedTax
            ? $this->message($key.'Rate', [':rate' => $this->esc($this->trimZeros($price->tax()->rate()->value()))])
            : $this->message($key, []);

        return $this->withPart($this->element('span', ['class' => 'price-tax'], $text));
    }

    /**
     * Adds the tax amount of the effective price if the price has a tax, class price-tax-amount,
     * with the message taxAmount, e.g. 'VAT :amount'.
     *
     * @return static
     * @throws LogicException If no price is set, call price() first.
     */
    public function taxAmount(): static
    {
        $price = $this->ensurePrice();

        if (!$price->hasTax()) {
            return clone $this;
        }

        $currency = $this->currencyOf($price);
        $amount = $this->roundForDisplay($price->discountGross(), true, $currency)
            ->minus($this->roundForDisplay($price->discountNet(), false, $currency));

        $text = $this->message('taxAmount', [':amount' => $this->formatAmount($amount, null, html: true)]);

        return $this->withPart($this->element('span', ['class' => 'price-tax-amount'], $text));
    }

    /**
     * Adds the effective price as escaped plain text without elements, e.g. "CHF 1'234.50".
     *
     * @param null|string $amount Null for usesGross(), otherwise 'gross' or 'net'.
     * @return static
     * @throws LogicException If no price is set, call price() first.
     */
    public function raw(null|string $amount = null): static
    {
        $price = $this->ensurePrice();
        $gross = $this->isGross($amount);
        $value = $gross ? $price->discountGross() : $price->discountNet();

        return $this->withPart($this->esc($this->formatAmount($value, $gross, html: false)));
    }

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
    public function amount(NumberInterface $amount, string $currencyKey, bool $plain = false): static
    {
        $currency = $this->currencyByKey($currencyKey);

        if ($plain) {
            return $this->withPart($this->esc($this->formatCurrencyAmount($amount, $currency, null, html: false)));
        }

        return $this->withPart(
            $this->element('span', ['class' => 'price-amount'], $this->formatCurrencyAmount($amount, $currency, null, html: true))
        );
    }

    /**
     * Returns the rendered output.
     *
     * @return string
     */
    public function render(): string
    {
        $output = implode($this->glue(), $this->parts);

        if ($this->wrap === null) {
            return $output;
        }

        [$element, $attributes] = $this->wrap;

        // the type and the currency of the numbers, e.g. for css and JS, the passed attributes win:
        if ($this->price !== null) {
            $attributes += [
                'data-price-type' => $this->price->type(),
                'data-price-currency' => $this->price->currencyKey(),
            ];
        }

        return $this->element($element, $attributes, $output);
    }

    /**
     * Returns the rendered output.
     *
     * @return string
     */
    public function __toString(): string
    {
        return $this->render();
    }

    /**
     * Returns the text between the parts, e.g. between the old price, the discount price and the tax text.
     *
     * @return string
     */
    protected function glue(): string
    {
        return ' ';
    }

    /**
     * Returns a new instance with the part added.
     *
     * @param string $html
     * @return static
     */
    protected function withPart(string $html): static
    {
        $new = clone $this;
        $new->parts[] = $html;
        return $new;
    }

    /**
     * Returns the amount as HTML element with currency and number elements.
     *
     * @param NumberInterface $amount
     * @param null|bool $gross True for the gross rounding step, false for the net one, null for decimals only.
     * @param string $class
     * @return string
     */
    protected function amountHtml(NumberInterface $amount, null|bool $gross, string $class): string
    {
        return $this->element('span', ['class' => $class], $this->formatAmount($amount, $gross, html: true));
    }

    /**
     * Returns the formatted amount, as HTML with price-currency and price-number elements or as plain text.
     *
     * @param NumberInterface $amount
     * @param null|bool $gross True for the gross rounding step, false for the net one, null for decimals only.
     * @param bool $html
     * @return string
     */
    protected function formatAmount(NumberInterface $amount, null|bool $gross, bool $html): string
    {
        return $this->formatCurrencyAmount($amount, $this->currencyOf($this->ensurePrice()), $gross, $html);
    }

    /**
     * Returns the amount formatted by the currency, as HTML with price-currency and price-number elements
     * or as plain text.
     *
     * @param NumberInterface $amount
     * @param CurrencyInterface $currency
     * @param null|bool $gross True for the gross rounding step, false for the net one, null for decimals only.
     * @param bool $html
     * @return string
     */
    protected function formatCurrencyAmount(NumberInterface $amount, CurrencyInterface $currency, null|bool $gross, bool $html): string
    {
        $amount = $gross === null
            ? $amount->round($currency->decimals(), $this->mode)
            : $this->roundForDisplay($amount, $gross, $currency);

        $number = $this->currencyFormatter->formatNumber($amount, $currency, $this->mode);
        $symbol = $this->showCurrency ? $currency->symbol() : '';

        if (!$html) {
            return $this->currencyFormatter->combine($number, $symbol, $currency);
        }

        // combine with placeholders and escape the text, then insert the number and symbol elements:
        $html = $this->esc($this->currencyFormatter->combine('{number}', $symbol === '' ? '' : '{symbol}', $currency));

        // a space between the currency and the number does not break, e.g. in a narrow column:
        if ($currency->symbolSeparator() === ' ') {
            $html = str_replace(' ', '&nbsp;', $html);
        }

        // the number with its value for JS, e.g. "1249.90" for "1.249,90":
        $value = $amount->round($currency->decimals(), $this->mode)->value();

        return strtr($html, [
            '{number}' => $this->element('data', ['class' => 'price-number', 'value' => $value], $this->esc($number)),
            '{symbol}' => $this->element('span', ['class' => 'price-currency'], $this->esc($symbol)),
        ]);
    }

    /**
     * Returns the amount rounded by the currency rounding step and decimals.
     * Unit prices are only rounded to the decimals, as they are not paid (e.g. CHF 4.96 / 100 g, not 4.95).
     *
     * @param NumberInterface $amount
     * @param bool $gross
     * @param CurrencyInterface $currency
     * @return NumberInterface
     */
    protected function roundForDisplay(NumberInterface $amount, bool $gross, CurrencyInterface $currency): NumberInterface
    {
        $step = $gross ? $currency->roundingGross() : $currency->roundingNet();

        if ($step !== null && $this->price?->unit() === null) {
            $amount = $amount->roundToStep($step, $this->mode);
        }

        return $amount->round($currency->decimals(), $this->mode);
    }

    /**
     * Returns the currency of the price, a default currency if unknown.
     *
     * @param PriceInterface $price
     * @return CurrencyInterface
     */
    protected function currencyOf(PriceInterface $price): CurrencyInterface
    {
        return $this->currencyByKey($price->currencyKey());
    }

    /**
     * Returns the currency of the key, a default currency if unknown.
     *
     * @param string $currencyKey
     * @return CurrencyInterface
     */
    protected function currencyByKey(string $currencyKey): CurrencyInterface
    {
        return $this->currencies->get($currencyKey) ?? new Currency($currencyKey);
    }

    /**
     * Returns true if gross amounts are used.
     *
     * @param null|string $amount
     * @return bool
     */
    protected function isGross(null|string $amount): bool
    {
        return match ($amount) {
            null => $this->ensurePrice()->usesGross(),
            'gross' => true,
            'net' => false,
            default => throw new InvalidArgumentException(sprintf('Amount must be gross or net, [%s] given', $amount)),
        };
    }

    /**
     * Returns the price.
     *
     * @return PriceInterface
     */
    protected function ensurePrice(): PriceInterface
    {
        return $this->price ?? throw new LogicException('No price set, call price() first');
    }

    /**
     * Returns the message with the replacements. The message is escaped, replacements must be escaped already.
     *
     * @param string $key
     * @param array<string, string> $replacements
     * @return string
     */
    protected function message(string $key, array $replacements): string
    {
        return strtr($this->esc($this->messages[$key] ?? ''), $replacements);
    }

    /**
     * Returns the element with the escaped attributes and the content.
     * A value null or true, or a name without a key, gives the name only, false skips it.
     * A class array is joined, another array is JSON encoded. Other values than strings,
     * numbers and Stringable are skipped, so a view does not break on an attribute.
     *
     * @param string $element
     * @param array<array-key, mixed> $attributes
     * @param string $content The content, must be escaped already.
     * @return string
     */
    protected function element(string $element, array $attributes, string $content): string
    {
        $attrs = '';

        foreach ($attributes as $key => $value) {
            // a name only, e.g. ['hidden'], ['hidden' => null] or ['hidden' => true]:
            if (is_int($key) || $value === null || $value === true) {
                $name = is_int($key) ? $value : $key;

                if (is_string($name)) {
                    $attrs .= ' '.$this->esc($name);
                }

                continue;
            }

            $value = match (true) {
                $value instanceof Stringable => $value->__toString(),
                is_array($value) && $key === 'class' => implode(' ', array_unique(array_filter($value, is_string(...)))),
                is_array($value) => json_encode($value),
                is_string($value) => $value,
                // the type is checked, false is skipped:
                is_int($value), is_float($value) => (string)$value,
                default => null,
            };

            // skipped, e.g. false, an object or an array JSON cannot encode:
            if (!is_string($value)) {
                continue;
            }

            $attrs .= ' '.$this->esc($key).'="'.$this->esc($value).'"';
        }

        return '<'.$element.$attrs.'>'.$content.'</'.$element.'>';
    }

    /**
     * Returns the escaped string.
     *
     * @param string $string
     * @return string
     */
    protected function esc(string $string): string
    {
        return htmlspecialchars($string, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
    }
}