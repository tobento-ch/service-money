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

use DateTimeImmutable;
use Tobento\Service\Money\Price\PriceInterface;

/**
 * Matches prices valid at the date: from <= now <= to. Prices without from and to always match.
 */
class DateFromTo implements RuleInterface
{
    /**
     * Create a new DateFromTo.
     *
     * @param null|DateTimeImmutable $now The date to check, null for the current time on each match.
     */
    public function __construct(
        protected null|DateTimeImmutable $now = null,
    ) {}

    /**
     * Returns the key of the rule.
     *
     * @return string
     */
    public function key(): string
    {
        return 'date.from.to';
    }

    /**
     * Returns null if the price does not match, otherwise the priority boost (0 for none).
     *
     * @param PriceInterface $price
     * @param null|int $quantity
     * @param array<array-key, mixed> $attributes
     * @return null|int
     */
    public function match(PriceInterface $price, null|int $quantity, array $attributes): null|int
    {
        $now = $this->now ?? new DateTimeImmutable();

        if ($price->from() !== null && $price->from() > $now) {
            return null;
        }

        if ($price->to() !== null && $price->to() < $now) {
            return null;
        }

        return 0;
    }
}