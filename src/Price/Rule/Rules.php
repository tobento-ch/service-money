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

use ArrayIterator;
use Tobento\Service\Money\Price\PriceInterface;
use Traversable;

/**
 * Immutable collection of rules indexed by key. Rules with the same key replace each other.
 */
class Rules implements RulesInterface
{
    /**
     * @var array<string, RuleInterface>
     */
    protected array $rules = [];

    /**
     * Create a new Rules.
     *
     * @param RuleInterface ...$rules
     */
    public function __construct(RuleInterface ...$rules)
    {
        foreach ($rules as $rule) {
            $this->rules[$rule->key()] = $rule;
        }
    }

    /**
     * Returns a new instance with the specified rules replacing all rules.
     *
     * @param RuleInterface ...$rules
     * @return static
     */
    public function withRules(RuleInterface ...$rules): static
    {
        $new = clone $this;
        $new->rules = [];

        foreach ($rules as $rule) {
            $new->rules[$rule->key()] = $rule;
        }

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

        foreach ($rules as $rule) {
            $new->rules[$rule->key()] = $rule;
        }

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

        foreach ($keys as $key) {
            unset($new->rules[$key]);
        }

        return $new;
    }

    /**
     * Returns true if a rule with the specified key exists, otherwise false.
     *
     * @param string $key
     * @return bool
     */
    public function has(string $key): bool
    {
        return isset($this->rules[$key]);
    }

    /**
     * Returns the rule by key or null if not found.
     *
     * @param string $key
     * @return null|RuleInterface
     */
    public function get(string $key): null|RuleInterface
    {
        return $this->rules[$key] ?? null;
    }

    /**
     * Returns all rules indexed by key.
     *
     * @return array<string, RuleInterface>
     */
    public function all(): array
    {
        return $this->rules;
    }

    /**
     * Returns null if one of the rules does not match the price, otherwise the sum of the priority boosts.
     *
     * @param PriceInterface $price
     * @param null|int $quantity The quantity or null for any quantity.
     * @param array<array-key, mixed> $attributes Context values for the rules.
     * @return null|int
     */
    public function match(PriceInterface $price, null|int $quantity, array $attributes): null|int
    {
        $boost = 0;

        foreach ($this->rules as $rule) {
            $ruleBoost = $rule->match($price, $quantity, $attributes);

            if ($ruleBoost === null) {
                return null;
            }

            $boost += $ruleBoost;
        }

        return $boost;
    }

    /**
     * Returns the number of rules.
     *
     * @return int
     */
    public function count(): int
    {
        return count($this->rules);
    }

    /**
     * Returns an iterator for the rules.
     *
     * @return Traversable<string, RuleInterface>
     */
    public function getIterator(): Traversable
    {
        return new ArrayIterator($this->rules);
    }
}