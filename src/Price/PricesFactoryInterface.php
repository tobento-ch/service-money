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

use Tobento\Service\Money\Currency\CurrencyInterface;
use Tobento\Service\Money\Exception\PriceCreateException;
use Tobento\Service\Money\Price\Rule\RuleInterface;
use Tobento\Service\Money\Price\Rule\RulesInterface;

/**
 * PricesFactoryInterface
 */
interface PricesFactoryInterface
{
    /**
     * Returns the price factory.
     *
     * @return PriceFactoryInterface
     */
    public function priceFactory(): PriceFactoryInterface;

    /**
     * Returns a new instance with the specified rules added to created prices (replaced if same key).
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
     * Returns a new instance with the specified rules replacing all rules, e.g. without the default rules.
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
     * Returns a new instance with the current currency: the prices in this currency are preferred
     * (Currency rule), prices in the default currency are converted and rounded to it.
     *
     * @param CurrencyInterface $currency
     * @return static
     */
    public function withCurrency(CurrencyInterface $currency): static;

    /**
     * Create a new Prices with the rules and a fallback price (zero, type 'fallback', default currency).
     * With a currency set (withCurrency()), the found prices are converted to it.
     *
     * @param PriceInterface ...$prices
     * @return PricesInterface
     * @throws PriceCreateException
     */
    public function createPrices(PriceInterface ...$prices): PricesInterface;

    /**
     * Create a new Prices from an array of price arrays such as stored product prices.
     * An entry that is not an array throws, with the key and the entry as data.
     *
     * @param array<array-key, mixed> $prices
     * @return PricesInterface
     * @throws PriceCreateException
     */
    public function createPricesFromArray(array $prices): PricesInterface;

    /**
     * Create new LinePrices from an array of price arrays such as stored tax totals, keeping the keys.
     * An entry that is not an array or prices in different currencies throw, with the data.
     *
     * @param array<array-key, mixed> $linePrices
     * @return LinePricesInterface
     * @throws PriceCreateException
     */
    public function createLinePricesFromArray(array $linePrices): LinePricesInterface;
}