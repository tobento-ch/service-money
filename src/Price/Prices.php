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

use ArrayIterator;
use Tobento\Service\Money\Currency\CurrencyInterface;
use Tobento\Service\Money\Exception\PriceNotFoundException;
use Tobento\Service\Money\Price\Rule\RuleInterface;
use Tobento\Service\Money\Price\Rule\Rules;
use Tobento\Service\Money\Price\Rule\RulesInterface;
use Traversable;

/**
 * Immutable collection of prices with rules to select the price for a context.
 */
class Prices implements PricesInterface
{
    /**
     * @var array<int, PriceInterface>
     */
    protected array $prices = [];

    /**
     * @var RulesInterface
     */
    protected RulesInterface $rules;

    /**
     * @var null|PriceInterface
     */
    protected null|PriceInterface $fallback = null;

    /**
     * @var null|CurrencyInterface
     */
    protected null|CurrencyInterface $currency = null;

    /**
     * @var null|PriceCalculatorInterface
     */
    protected null|PriceCalculatorInterface $calculator = null;

    /**
     * Create a new Prices, e.g. new Prices($regular, $break). Set the rules and the fallback
     * price with withRules() and withFallback(); without rules all prices match.
     *
     * @param PriceInterface ...$prices
     */
    public function __construct(PriceInterface ...$prices)
    {
        $this->prices = array_values($prices);
        $this->rules = new Rules();
    }

    /**
     * Returns a new instance with the specified prices replacing all prices.
     * The rules and the fallback price are kept.
     *
     * @param PriceInterface ...$prices
     * @return static
     */
    public function withPrices(PriceInterface ...$prices): static
    {
        $new = clone $this;
        $new->prices = array_values($prices);
        return $new;
    }

    /**
     * Returns a new instance with the specified prices added.
     *
     * @param PriceInterface ...$prices
     * @return static
     */
    public function withAddedPrice(PriceInterface ...$prices): static
    {
        $new = clone $this;

        foreach ($prices as $price) {
            $new->prices[] = $price;
        }

        return $new;
    }

    /**
     * Returns a new instance without the specified prices (the same instances).
     *
     * @param PriceInterface ...$prices
     * @return static
     */
    public function withoutPrice(PriceInterface ...$prices): static
    {
        $new = clone $this;
        $new->prices = array_values(array_filter(
            $new->prices,
            fn (PriceInterface $price): bool => !in_array($price, $prices, true)
        ));
        return $new;
    }

    /**
     * Returns a new instance with the specified rules added (replaced if same key).
     *
     * @param RuleInterface ...$rules
     * @return static
     */
    public function withAddedRule(RuleInterface ...$rules): static
    {
        $new = clone $this;
        $new->rules = $this->rules->withAddedRule(...$rules);
        return $new;
    }

    /**
     * Returns a new instance without the rules with the specified keys.
     *
     * @param string ...$keys
     * @return static
     */
    public function withoutRule(string ...$keys): static
    {
        $new = clone $this;
        $new->rules = $this->rules->withoutRule(...$keys);
        return $new;
    }

    /**
     * Returns a new instance with the specified rules replacing all rules.
     *
     * @param RulesInterface $rules
     * @return static
     */
    public function withRules(RulesInterface $rules): static
    {
        $new = clone $this;
        $new->rules = $rules;
        return $new;
    }

    /**
     * Returns the rules.
     *
     * @return RulesInterface
     */
    public function rules(): RulesInterface
    {
        return $this->rules;
    }

    /**
     * Returns a new instance with the specified fallback price.
     *
     * @param null|PriceInterface $fallback
     * @return static
     */
    public function withFallback(null|PriceInterface $fallback): static
    {
        $new = clone $this;
        $new->fallback = $fallback;
        return $new;
    }

    /**
     * Returns the fallback price or null if none.
     *
     * @return null|PriceInterface
     */
    public function fallback(): null|PriceInterface
    {
        return $this->fallback;
    }

    /**
     * Returns a new instance converting the found prices to the currency, rounded by the currency.
     * Prices in the currency are fixed prices and returned as they are.
     *
     * @param CurrencyInterface $currency The current currency.
     * @param PriceCalculatorInterface $calculator A calculator with a currency converter.
     * @return static
     */
    public function withCurrency(CurrencyInterface $currency, PriceCalculatorInterface $calculator): static
    {
        $new = clone $this;
        $new->currency = $currency;
        $new->calculator = $calculator;
        return $new;
    }

    /**
     * Returns the price to charge for the context: the cheapest of the available prices with the highest priority.
     * If none of the type is available, any type is used, otherwise the fallback price.
     *
     * @param int $quantity
     * @param array<array-key, mixed> $attributes Context values for the rules.
     * @param null|string $type Such as 'regular' or null for any type.
     * @return PriceInterface
     * @throws PriceNotFoundException If no price is available and no fallback price is set.
     */
    public function find(int $quantity = 1, array $attributes = [], null|string $type = null): PriceInterface
    {
        return $this->findFor($quantity, $attributes, $type);
    }

    /**
     * Returns the cheapest price for the context, by default for any quantity including the price breaks,
     * e.g. for "from CHF 9.00" on a product list. Like find(), only the prices with the highest priority
     * are compared (no mixing of currencies), then any type is used, otherwise the fallback price.
     *
     * @param null|int $quantity Null for any quantity.
     * @param array<array-key, mixed> $attributes Context values for the rules.
     * @param null|string $type Such as 'regular' or null for any type.
     * @return PriceInterface
     * @throws PriceNotFoundException If no price is available and no fallback price is set.
     */
    public function findCheapest(null|int $quantity = null, array $attributes = [], null|string $type = null): PriceInterface
    {
        return $this->findFor($quantity, $attributes, $type);
    }

    /**
     * Returns true if a price is available for the context, otherwise false. The fallback price is not considered.
     *
     * @param int $quantity
     * @param array<array-key, mixed> $attributes
     * @param null|string $type
     * @return bool
     */
    public function has(int $quantity = 1, array $attributes = [], null|string $type = null): bool
    {
        return $this->filterAvailable(
            quantity: $quantity,
            attributes: $attributes,
            type: $type,
            highestPriority: false,
        )->count() > 0;
    }

    /**
     * Returns a new instance with the prices matching all rules. The rule boosts are only used
     * to select the prices with the highest priority; the returned prices keep their stored priority.
     *
     * @param null|int $quantity Null for any quantity.
     * @param array<array-key, mixed> $attributes
     * @param null|string $type
     * @param bool $highestPriority If true, only the prices with the highest priority.
     * @return static
     */
    public function filterAvailable(
        null|int $quantity = 1,
        array $attributes = [],
        null|string $type = null,
        bool $highestPriority = true,
    ): static {
        $new = clone $this;
        $available = [];
        $priorities = [];
        $highest = null;

        foreach ($new->prices as $price) {
            if ($type !== null && $price->type() !== $type) {
                continue;
            }

            $boost = $new->rules->match($price, $quantity, $attributes);

            if ($boost === null) {
                continue;
            }

            // the boosted priority is only used for the selection, the price itself is not changed:
            $priority = $price->priority() + $boost;
            $available[] = $price;
            $priorities[] = $priority;

            if ($highest === null || $priority > $highest) {
                $highest = $priority;
            }
        }

        if ($highestPriority) {
            $available = array_filter(
                $available,
                fn (PriceInterface $price, int $index): bool => $priorities[$index] === $highest,
                ARRAY_FILTER_USE_BOTH,
            );
        }

        $new->prices = array_values($available);
        return $new;
    }

    /**
     * Returns a new instance with the prices of the specified types only.
     *
     * @param string ...$types
     * @return static
     */
    public function filterType(string ...$types): static
    {
        return $this->filter(fn (PriceInterface $price): bool => in_array($price->type(), $types, true));
    }

    /**
     * Returns a new instance with the filtered prices.
     *
     * @param callable(PriceInterface): bool $callback
     * @return static
     */
    public function filter(callable $callback): static
    {
        $new = clone $this;
        $new->prices = array_values(array_filter($new->prices, $callback));
        return $new;
    }

    /**
     * Returns a new instance with the mapped prices, e.g. to convert all prices.
     *
     * @param callable(PriceInterface): PriceInterface $callback
     * @return static
     */
    public function map(callable $callback): static
    {
        $new = clone $this;
        $new->prices = array_map(fn (PriceInterface $price): PriceInterface => $callback($price), $new->prices);
        return $new;
    }

    /**
     * Returns a new instance with the prices sorted by the callback.
     *
     * @param callable(PriceInterface, PriceInterface): int $callback
     * @return static
     */
    public function sort(callable $callback): static
    {
        $new = clone $this;
        usort($new->prices, $callback);
        return $new;
    }

    /**
     * Returns a new instance with the prices sorted by the effective price.
     *
     * @param bool $ascending
     * @return static
     */
    public function sortByPrice(bool $ascending = true): static
    {
        return $this->sort(
            fn (PriceInterface $a, PriceInterface $b): int => $ascending
                ? $a->get()->compare($b->get())
                : $b->get()->compare($a->get())
        );
    }

    /**
     * Returns a new instance with the prices sorted by quantity, e.g. for a price break table.
     *
     * @param bool $ascending
     * @return static
     */
    public function sortByQuantity(bool $ascending = true): static
    {
        return $this->sort(
            fn (PriceInterface $a, PriceInterface $b): int => $ascending
                ? $a->quantity() <=> $b->quantity()
                : $b->quantity() <=> $a->quantity()
        );
    }

    /**
     * Returns the first price or null if none.
     *
     * @return null|PriceInterface
     */
    public function first(): null|PriceInterface
    {
        $key = array_key_first($this->prices);

        return $key === null ? null : $this->prices[$key];
    }

    /**
     * Returns the last price or null if none.
     *
     * @return null|PriceInterface
     */
    public function last(): null|PriceInterface
    {
        $key = array_key_last($this->prices);

        return $key === null ? null : $this->prices[$key];
    }

    /**
     * Returns all prices.
     *
     * @return array<int, PriceInterface>
     */
    public function all(): array
    {
        return $this->prices;
    }

    /**
     * Returns all prices as arrays, e.g. to store them.
     *
     * @return array<int, array<string, mixed>>
     */
    public function toArray(): array
    {
        return array_map(fn (PriceInterface $price): array => $price->toArray(), $this->prices);
    }

    /**
     * Returns all prices as arrays for json.
     *
     * @return array<int, array<string, mixed>>
     */
    public function jsonSerialize(): array
    {
        return $this->toArray();
    }

    /**
     * Returns the number of prices.
     *
     * @return int
     */
    public function count(): int
    {
        return count($this->prices);
    }

    /**
     * Returns an iterator for the prices.
     *
     * @return Traversable<int, PriceInterface>
     */
    public function getIterator(): Traversable
    {
        return new ArrayIterator($this->prices);
    }

    /**
     * Returns the cheapest of the available prices with the highest priority,
     * otherwise of any type, otherwise the fallback price.
     *
     * @param null|int $quantity Null for any quantity.
     * @param array<array-key, mixed> $attributes
     * @param null|string $type
     * @return PriceInterface
     */
    protected function findFor(null|int $quantity, array $attributes, null|string $type): PriceInterface
    {
        $price = $this->filterAvailable($quantity, $attributes, $type)->sortByPrice()->first();

        if ($price !== null) {
            return $this->toCurrency($price);
        }

        if ($type !== null) {
            return $this->findFor($quantity, $attributes, null);
        }

        return $this->toCurrency($this->fallback ?? throw new PriceNotFoundException(
            'No price available and no fallback price set, use withFallback() or create the prices with the PricesFactory'
        ));
    }

    /**
     * Returns the price converted and rounded to the currency, a price in the currency as it is (fixed price).
     *
     * @param PriceInterface $price
     * @return PriceInterface
     */
    protected function toCurrency(PriceInterface $price): PriceInterface
    {
        if ($this->currency === null
            || $this->calculator === null
            || $price->currencyKey() === $this->currency->key()
        ) {
            return $price;
        }

        return $this->calculator->round(
            $this->calculator->convert($price, $this->currency->key()),
            $this->currency,
        );
    }
}