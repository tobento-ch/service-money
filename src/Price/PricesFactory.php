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
use Tobento\Service\Money\Exception\CurrencyMismatchException;
use Tobento\Service\Money\Exception\PriceCreateException;
use Tobento\Service\Money\Price\Rule\Active;
use Tobento\Service\Money\Price\Rule\Country;
use Tobento\Service\Money\Price\Rule\Currency;
use Tobento\Service\Money\Price\Rule\DateFromTo;
use Tobento\Service\Money\Price\Rule\Quantity;
use Tobento\Service\Money\Price\Rule\Role;
use Tobento\Service\Money\Price\Rule\RuleInterface;
use Tobento\Service\Money\Price\Rule\Rules;
use Tobento\Service\Money\Price\Rule\RulesInterface;

/**
 * PricesFactory
 */
class PricesFactory implements PricesFactoryInterface
{
    /**
     * @var RulesInterface
     */
    protected RulesInterface $rules;

    /**
     * @var null|CurrencyInterface
     */
    protected null|CurrencyInterface $currency = null;

    /**
     * Create a new PricesFactory.
     *
     * The default rules are safe without context: only active, valid, general prices
     * (no country or role) in the default currency match. Replace a rule per request with
     * the context, e.g. withAddedRule(new Role('reseller')), as rules with the same key replace each other.
     *
     * @param PriceFactoryInterface $priceFactory
     * @param null|RulesInterface $rules Null for the default rules.
     */
    public function __construct(
        protected PriceFactoryInterface $priceFactory,
        null|RulesInterface $rules = null,
    ) {
        $defaultCurrencyKey = $priceFactory->defaultCurrencyKey();

        $this->rules = $rules ?? new Rules(
            new Active(),
            new Quantity(),
            new DateFromTo(),
            new Currency($defaultCurrencyKey, $defaultCurrencyKey),
            new Country(null),
            new Role(null),
        );
    }

    /**
     * Returns the price factory.
     *
     * @return PriceFactoryInterface
     */
    public function priceFactory(): PriceFactoryInterface
    {
        return $this->priceFactory;
    }

    /**
     * Returns a new instance with the specified rules added to created prices (replaced if same key).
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
     * Returns a new instance with the specified rules replacing all rules, e.g. without the default rules.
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
     * Returns a new instance with the current currency: the prices in this currency are preferred
     * (Currency rule), prices in the default currency are converted and rounded to it.
     *
     * @param CurrencyInterface $currency
     * @return static
     */
    public function withCurrency(CurrencyInterface $currency): static
    {
        $new = clone $this;
        $new->currency = $currency;
        $new->rules = $this->rules->withAddedRule(
            new Currency($currency->key(), $this->priceFactory()->defaultCurrencyKey())
        );
        return $new;
    }

    /**
     * Create a new Prices with the rules and a fallback price (zero, type 'fallback', default currency).
     * With a currency set (withCurrency()), the found prices are converted to it.
     *
     * @param PriceInterface ...$prices
     * @return PricesInterface
     * @throws PriceCreateException
     */
    public function createPrices(PriceInterface ...$prices): PricesInterface
    {
        $created = new Prices(...$prices)
            ->withRules($this->rules)
            ->withFallback($this->priceFactory()->createPrice(type: 'fallback'));

        return $this->currency === null
            ? $created
            : $created->withCurrency($this->currency, $this->priceFactory()->calculator());
    }

    /**
     * Create a new Prices from an array of price arrays such as stored product prices.
     * An entry that is not an array throws, with the key and the entry as data.
     *
     * @param array<array-key, mixed> $prices
     * @return PricesInterface
     * @throws PriceCreateException
     */
    public function createPricesFromArray(array $prices): PricesInterface
    {
        $created = [];

        foreach ($prices as $key => $price) {
            // not silently skipped, e.g. a broken sale price would charge the regular price:
            if (!is_array($price)) {
                throw new PriceCreateException(
                    data: [$key => $price],
                    message: sprintf('Invalid price at [%s], an array expected', $key),
                );
            }

            $created[] = $this->priceFactory()->createPriceFromArray($price);
        }

        return $this->createPrices(...$created);
    }

    /**
     * Create new LinePrices from an array of price arrays such as stored tax totals, keeping the keys.
     * An entry that is not an array or prices in different currencies throw, with the data.
     *
     * @param array<array-key, mixed> $linePrices
     * @return LinePricesInterface
     * @throws PriceCreateException
     */
    public function createLinePricesFromArray(array $linePrices): LinePricesInterface
    {
        $created = [];

        foreach ($linePrices as $key => $price) {
            if (!is_array($price)) {
                throw new PriceCreateException(
                    data: [$key => $price],
                    message: sprintf('Invalid price at [%s], an array expected', $key),
                );
            }

            $created[$key] = $this->priceFactory()->createPriceFromArray($price);
        }

        try {
            return new LinePrices(prices: $created);
        } catch (CurrencyMismatchException $e) {
            throw new PriceCreateException(data: $linePrices, message: $e->getMessage(), previous: $e);
        }
    }
}