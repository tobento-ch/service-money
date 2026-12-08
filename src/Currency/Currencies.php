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

use ArrayIterator;
use Tobento\Service\Money\Exception\InvalidArgumentException;
use Tobento\Service\Money\Exception\LogicException;
use Traversable;

/**
 * Currencies
 */
class Currencies implements CurrenciesInterface
{
    /**
     * @var array<string, CurrencyInterface>
     */
    protected array $currencies = [];

    /**
     * @var null|string The key of the default currency, null for the first.
     */
    protected null|string $defaultKey = null;

    /**
     * Create a new Currencies.
     *
     * @param CurrencyInterface ...$currencies
     */
    public function __construct(CurrencyInterface ...$currencies)
    {
        foreach ($currencies as $currency) {
            $this->currencies[$currency->key()] = $currency;
        }
    }

    /**
     * Returns a new instance with the specified currencies only, replacing all.
     *
     * @param CurrencyInterface ...$currencies
     * @return static
     */
    public function withCurrencies(CurrencyInterface ...$currencies): static
    {
        $new = clone $this;
        $new->currencies = [];

        foreach ($currencies as $currency) {
            $new->currencies[$currency->key()] = $currency;
        }

        return $new;
    }

    /**
     * Returns a new instance with the specified currencies added (replaced if same key).
     *
     * @param CurrencyInterface ...$currencies
     * @return static
     */
    public function withAddedCurrency(CurrencyInterface ...$currencies): static
    {
        $new = clone $this;

        foreach ($currencies as $currency) {
            $new->currencies[$currency->key()] = $currency;
        }

        return $new;
    }

    /**
     * Returns true if a currency with the specified key exists, otherwise false.
     *
     * @param string $key
     * @return bool
     */
    public function has(string $key): bool
    {
        return isset($this->currencies[$key]);
    }

    /**
     * Returns the currency by key or null if not found.
     *
     * @param string $key
     * @return null|CurrencyInterface
     */
    public function get(string $key): null|CurrencyInterface
    {
        return $this->currencies[$key] ?? null;
    }

    /**
     * Returns all currencies indexed by key.
     *
     * @return array<string, CurrencyInterface>
     */
    public function all(): array
    {
        return $this->currencies;
    }

    /**
     * Returns a new instance with only the currencies of the specified keys.
     *
     * @param string ...$keys Such as 'CHF'.
     * @return static
     */
    public function only(string ...$keys): static
    {
        $new = clone $this;
        $new->currencies = array_intersect_key($this->currencies, array_flip($keys));
        return $new;
    }

    /**
     * Returns a new instance without the currencies of the specified keys.
     *
     * @param string ...$keys Such as 'EUR'.
     * @return static
     */
    public function except(string ...$keys): static
    {
        $new = clone $this;
        $new->currencies = array_diff_key($this->currencies, array_flip($keys));
        return $new;
    }

    /**
     * Returns a new instance with the currencies the callback returns true for.
     *
     * @param callable(CurrencyInterface): bool $callback
     * @return static
     */
    public function filter(callable $callback): static
    {
        $new = clone $this;
        $new->currencies = array_filter($this->currencies, $callback);
        return $new;
    }

    /**
     * Returns a new instance with the currencies sorted by the callback.
     *
     * @param callable(CurrencyInterface, CurrencyInterface): int $callback
     * @return static
     */
    public function sort(callable $callback): static
    {
        $new = clone $this;
        // keep the default, the first currency if none is set:
        if (!empty($this->currencies)) {
            $new->defaultKey = $this->default()->key();
        }

        uasort($new->currencies, $callback);
        return $new;
    }

    /**
     * Returns all currencies as arrays, indexed by their key, the default one with 'default' => true, e.g. to store them or for json. createCurrenciesFromArray() of the CurrenciesFactory creates them again.
     *
     * @return array<string, array<string, mixed>>
     */
    public function toArray(): array
    {
        $defaultKey = empty($this->currencies) ? null : $this->default()->key();

        return array_map(
            fn (CurrencyInterface $currency): array => [...$currency->toArray(), 'default' => $currency->key() === $defaultKey],
            $this->currencies
        );
    }

    /**
     * Returns all currencies as arrays for json.
     *
     * @return array<string, array<string, mixed>>
     */
    public function jsonSerialize(): array
    {
        return $this->toArray();
    }

    /**
     * Returns the number of currencies.
     *
     * @return int
     */
    public function count(): int
    {
        return count($this->currencies);
    }

    /**
     * Returns an iterator for the currencies.
     *
     * @return Traversable<string, CurrencyInterface>
     */
    public function getIterator(): Traversable
    {
        return new ArrayIterator($this->currencies);
    }

    /**
     * Returns a new instance with the specified currency as default.
     *
     * @param string $key Such as 'CHF'.
     * @return static
     * @throws InvalidArgumentException If the currency does not exist.
     */
    public function withDefault(string $key): static
    {
        if (!$this->has($key)) {
            throw new InvalidArgumentException(sprintf('Default currency [%s] does not exist', $key));
        }

        $new = clone $this;
        $new->defaultKey = $key;
        return $new;
    }

    /**
     * Returns the default currency: the one set with withDefault() if it still exists, otherwise the first.
     *
     * @return CurrencyInterface
     * @throws LogicException If there are no currencies.
     */
    public function default(): CurrencyInterface
    {
        // The first if none is set or the default was removed, e.g. by only() or except():
        $currency = ($this->defaultKey === null ? null : $this->get($this->defaultKey)) ?? $this->first();

        if ($currency === null) {
            throw new LogicException('No default currency, there are no currencies');
        }

        return $currency;
    }

    /**
     * Returns the first currency, null if none.
     *
     * @return null|CurrencyInterface
     */
    public function first(): null|CurrencyInterface
    {
        $key = array_key_first($this->currencies);

        return $key === null ? null : $this->currencies[$key];
    }
}