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

namespace Tobento\Service\Money\Tax;

use Tobento\Service\Money\Number\Number;
use Tobento\Service\Money\Number\NumberInterface;

/**
 * Represents the tax of a sum of prices with different taxes, e.g. a cart total with 8.1% and 2.6%:
 * the price includes tax, but has no single rate. The amounts cannot be recalculated from it,
 * use the tax breakdown of the line prices for the tax per rate.
 */
final class MixedTax implements TaxInterface
{
    /**
     * Returns the id.
     *
     * @return int|string
     */
    public function id(): int|string
    {
        return 'mixed';
    }

    /**
     * Returns the rate in percent, zero as there is no single rate.
     *
     * @return NumberInterface
     */
    public function rate(): NumberInterface
    {
        return new Number('0');
    }

    /**
     * Returns the identity built from the id and the rate: 'mixed|0', as the rate is always zero.
     *
     * @return string
     */
    public function identity(): string
    {
        return $this->id().'|0';
    }

    /**
     * Returns the name.
     *
     * @return string
     */
    public function name(): string
    {
        return '';
    }

    /**
     * Returns the taxes this tax is made of, empty as the taxes of the sum are unknown.
     *
     * @return TaxesInterface
     */
    public function taxes(): TaxesInterface
    {
        return new Taxes();
    }

    /**
     * Returns true if the tax is made of other taxes, otherwise false.
     *
     * @return bool
     */
    public function hasTaxes(): bool
    {
        return false;
    }

    /**
     * Returns the taxable amount of the specified tax: the net.
     *
     * @param TaxInterface $tax
     * @param NumberInterface $net
     * @param NumberInterface $previous The sum of the tax amounts before it.
     * @return NumberInterface
     */
    public function taxableAmount(TaxInterface $tax, NumberInterface $net, NumberInterface $previous): NumberInterface
    {
        return $net;
    }

    /**
     * Returns the object as array, with the type so a stored snapshot is created as MixedTax again.
     *
     * @return array<string, mixed>
     */
    public function toArray(): array
    {
        return [
            'type' => 'mixed',
            'id' => $this->id(),
            'rate' => $this->rate()->value(),
            'name' => $this->name(),
        ];
    }

    /**
     * Returns the tax as array for json.
     *
     * @return array<string, mixed>
     */
    public function jsonSerialize(): array
    {
        return $this->toArray();
    }
}