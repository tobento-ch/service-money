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

namespace Tobento\Service\Money\Currency;

/**
 * The current currency resolved from sources on first use, e.g. the visitor's choice in the session,
 * the user's preference or the country. Each source returns a currency key or null, the first key
 * of an existing currency wins, otherwise the default currency.
 *
 * Only the specified currencies can be the current currency, e.g. only CHF.
 */
class ResolvingCurrentCurrency implements CurrentCurrencyInterface
{
    /**
     * @var array<int, callable(): mixed>
     */
    protected array $sources;

    /**
     * @var null|CurrencyInterface The resolved currency.
     */
    protected null|CurrencyInterface $currency = null;

    /**
     * Create a new ResolvingCurrentCurrency.
     *
     * @param CurrenciesInterface $currencies The allowed currencies, the default is the fallback.
     * @param callable(): mixed ...$sources Return a currency key such as 'EUR' or null, in the order of priority.
     */
    public function __construct(
        protected CurrenciesInterface $currencies,
        callable ...$sources,
    ) {
        $this->sources = array_values($sources);
    }

    /**
     * Returns the current currency.
     *
     * @return CurrencyInterface
     */
    public function currency(): CurrencyInterface
    {
        return $this->currency ??= $this->resolve();
    }

    /**
     * Returns the key of the current currency such as 'CHF'.
     *
     * @return string
     */
    public function key(): string
    {
        return $this->currency()->key();
    }

    /**
     * Returns the currency of the first source returning an existing currency key, otherwise the default.
     *
     * @return CurrencyInterface
     */
    protected function resolve(): CurrencyInterface
    {
        foreach ($this->sources as $source) {
            $key = $source();

            if (is_string($key) && $key !== '' && $currency = $this->currencies->get($key)) {
                return $currency;
            }
        }

        return $this->currencies->default();
    }
}