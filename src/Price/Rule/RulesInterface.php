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

namespace Tobento\Service\Money\Price\Rule;

use Countable;
use IteratorAggregate;
use Tobento\Service\Money\Price\PriceInterface;

/**
 * Immutable collection of rules indexed by key. Rules with the same key replace each other.
 *
 * @extends IteratorAggregate<string, RuleInterface>
 */
interface RulesInterface extends IteratorAggregate, Countable
{
    /**
     * Returns a new instance with the specified rules replacing all rules.
     *
     * @param RuleInterface ...$rules
     * @return static
     */
    public function withRules(RuleInterface ...$rules): static;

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
     * Returns true if a rule with the specified key exists, otherwise false.
     *
     * @param string $key
     * @return bool
     */
    public function has(string $key): bool;

    /**
     * Returns the rule by key or null if not found.
     *
     * @param string $key
     * @return null|RuleInterface
     */
    public function get(string $key): null|RuleInterface;

    /**
     * Returns all rules indexed by key.
     *
     * @return array<string, RuleInterface>
     */
    public function all(): array;

    /**
     * Returns null if one of the rules does not match the price, otherwise the sum of the priority boosts.
     *
     * @param PriceInterface $price
     * @param null|int $quantity The quantity or null for any quantity.
     * @param array<array-key, mixed> $attributes Context values for the rules.
     * @return null|int
     */
    public function match(PriceInterface $price, null|int $quantity, array $attributes): null|int;
}