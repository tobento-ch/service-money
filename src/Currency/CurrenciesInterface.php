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

use Countable;
use IteratorAggregate;
use Tobento\Service\Money\Exception\InvalidArgumentException;
use Tobento\Service\Money\Exception\LogicException;
use JsonSerializable;

/**
 * CurrenciesInterface
 *
 * @extends IteratorAggregate<string, CurrencyInterface>
 */
interface CurrenciesInterface extends IteratorAggregate, Countable, JsonSerializable
{
    /**
     * Returns a new instance with the specified currencies only, replacing all.
     *
     * @param CurrencyInterface ...$currencies
     * @return static
     */
    public function withCurrencies(CurrencyInterface ...$currencies): static;

    /**
     * Returns a new instance with the specified currencies added (replaced if same key).
     *
     * @param CurrencyInterface ...$currencies
     * @return static
     */
    public function withAddedCurrency(CurrencyInterface ...$currencies): static;

    /**
     * Returns true if a currency with the specified key exists, otherwise false.
     *
     * @param string $key
     * @return bool
     */
    public function has(string $key): bool;

    /**
     * Returns the currency by key or null if not found.
     *
     * @param string $key
     * @return null|CurrencyInterface
     */
    public function get(string $key): null|CurrencyInterface;

    /**
     * Returns all currencies indexed by key.
     *
     * @return array<string, CurrencyInterface>
     */
    public function all(): array;

    /**
     * Returns a new instance with only the currencies of the specified keys.
     *
     * @param string ...$keys Such as 'CHF'.
     * @return static
     */
    public function only(string ...$keys): static;

    /**
     * Returns a new instance without the currencies of the specified keys.
     *
     * @param string ...$keys Such as 'EUR'.
     * @return static
     */
    public function except(string ...$keys): static;

    /**
     * Returns a new instance with the currencies the callback returns true for.
     *
     * @param callable(CurrencyInterface): bool $callback
     * @return static
     */
    public function filter(callable $callback): static;

    /**
     * Returns a new instance with the currencies sorted by the callback.
     *
     * @param callable(CurrencyInterface, CurrencyInterface): int $callback
     * @return static
     */
    public function sort(callable $callback): static;

    /**
     * Returns all currencies as arrays, indexed by their key, the default one with 'default' => true, e.g. to store them or for json. createCurrenciesFromArray() of the CurrenciesFactory creates them again.
     *
     * @return array<string, array<string, mixed>>
     */
    public function toArray(): array;

    /**
     * Returns a new instance with the specified currency as default.
     *
     * @param string $key Such as 'CHF'.
     * @return static
     * @throws InvalidArgumentException If the currency does not exist.
     */
    public function withDefault(string $key): static;

    /**
     * Returns the default currency: the one set with withDefault(), otherwise the first.
     *
     * @return CurrencyInterface
     * @throws LogicException If there are no currencies.
     */
    public function default(): CurrencyInterface;

    /**
     * Returns the first currency, null if none.
     *
     * @return null|CurrencyInterface
     */
    public function first(): null|CurrencyInterface;
}