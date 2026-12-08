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

use Countable;
use IteratorAggregate;
use JsonSerializable;
use Tobento\Service\Money\Currency\CurrencyInterface;
use Tobento\Service\Money\Exception\PriceNotFoundException;
use Tobento\Service\Money\Price\Rule\RuleInterface;
use Tobento\Service\Money\Price\Rule\RulesInterface;

/**
 * Immutable collection of prices with rules to select the price for a context.
 *
 * @extends IteratorAggregate<int, PriceInterface>
 */
interface PricesInterface extends IteratorAggregate, Countable, JsonSerializable
{
    /**
     * Returns a new instance with the specified prices replacing all prices.
     * The rules and the fallback price are kept.
     *
     * @param PriceInterface ...$prices
     * @return static
     */
    public function withPrices(PriceInterface ...$prices): static;

    /**
     * Returns a new instance with the specified prices added.
     *
     * @param PriceInterface ...$prices
     * @return static
     */
    public function withAddedPrice(PriceInterface ...$prices): static;

    /**
     * Returns a new instance without the specified prices (the same instances).
     *
     * @param PriceInterface ...$prices
     * @return static
     */
    public function withoutPrice(PriceInterface ...$prices): static;

    /**
     * Returns a new instance with the specified rules added (replaced if same key).
     *
     * @param RuleInterface ...$rules
     * @return static
     */
    public function withAddedRule(RuleInterface ...$rules): static;

    /**
     * Returns a new instance without the rules with the specified keys.
     *
     * @param string ...$keys
     * @return static
     */
    public function withoutRule(string ...$keys): static;

    /**
     * Returns a new instance with the specified rules replacing all rules.
     *
     * @param RulesInterface $rules
     * @return static
     */
    public function withRules(RulesInterface $rules): static;

    /**
     * Returns the rules.
     *
     * @return RulesInterface
     */
    public function rules(): RulesInterface;

    /**
     * Returns a new instance with the specified fallback price.
     *
     * @param null|PriceInterface $fallback
     * @return static
     */
    public function withFallback(null|PriceInterface $fallback): static;

    /**
     * Returns the fallback price or null if none.
     *
     * @return null|PriceInterface
     */
    public function fallback(): null|PriceInterface;

    /**
     * Returns a new instance converting the found prices to the currency, rounded by the currency.
     * Prices in the currency are fixed prices and returned as they are.
     *
     * @param CurrencyInterface $currency The current currency.
     * @param PriceCalculatorInterface $calculator A calculator with a currency converter.
     * @return static
     */
    public function withCurrency(CurrencyInterface $currency, PriceCalculatorInterface $calculator): static;

    /**
     * Returns the price to charge for the context: the cheapest of the available prices with the highest priority.
     * If none of the type is available, any type is used, otherwise the fallback price.
     * With a currency set (withCurrency()), the price is converted and rounded to it if in another currency.
     *
     * @param int $quantity
     * @param array<array-key, mixed> $attributes Context values for the rules.
     * @param null|string $type Such as 'regular' or null for any type.
     * @return PriceInterface
     * @throws PriceNotFoundException If no price is available and no fallback price is set.
     */
    public function find(int $quantity = 1, array $attributes = [], null|string $type = null): PriceInterface;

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
    public function findCheapest(null|int $quantity = null, array $attributes = [], null|string $type = null): PriceInterface;

    /**
     * Returns true if a price is available for the context, otherwise false. The fallback price is not considered.
     *
     * @param int $quantity
     * @param array<array-key, mixed> $attributes
     * @param null|string $type
     * @return bool
     */
    public function has(int $quantity = 1, array $attributes = [], null|string $type = null): bool;

    /**
     * Returns a new instance with the prices matching all rules. The rule boosts are only used
     * to select the prices with the highest priority; the returned prices keep their stored priority.
     * Use for selection and display, e.g. to list
     * price breaks: filterAvailable(quantity: null, type: 'break').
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
    ): static;

    /**
     * Returns a new instance with the prices of the specified types only.
     *
     * @param string ...$types
     * @return static
     */
    public function filterType(string ...$types): static;

    /**
     * Returns a new instance with the filtered prices.
     *
     * @param callable(PriceInterface): bool $callback
     * @return static
     */
    public function filter(callable $callback): static;

    /**
     * Returns a new instance with the mapped prices, e.g. to convert all prices.
     *
     * @param callable(PriceInterface): PriceInterface $callback
     * @return static
     */
    public function map(callable $callback): static;

    /**
     * Returns a new instance with the prices sorted by the callback.
     *
     * @param callable(PriceInterface, PriceInterface): int $callback
     * @return static
     */
    public function sort(callable $callback): static;

    /**
     * Returns a new instance with the prices sorted by the effective price.
     *
     * @param bool $ascending
     * @return static
     */
    public function sortByPrice(bool $ascending = true): static;

    /**
     * Returns a new instance with the prices sorted by quantity, e.g. for a price break table.
     *
     * @param bool $ascending
     * @return static
     */
    public function sortByQuantity(bool $ascending = true): static;

    /**
     * Returns the first price or null if none.
     *
     * @return null|PriceInterface
     */
    public function first(): null|PriceInterface;

    /**
     * Returns the last price or null if none.
     *
     * @return null|PriceInterface
     */
    public function last(): null|PriceInterface;
    
    /**
     * Returns all prices.
     *
     * @return array<int, PriceInterface>
     */
    public function all(): array;

    /**
     * Returns all prices as arrays, e.g. to store them.
     *
     * @return array<int, array<string, mixed>>
     */
    public function toArray(): array;
}