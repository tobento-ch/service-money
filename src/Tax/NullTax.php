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
 * Represents no tax. Not the same as a tax with a rate of zero.
 */
final class NullTax implements TaxInterface
{
    /**
     * Returns the id.
     *
     * @return int|string
     */
    public function id(): int|string
    {
        return 0;
    }

    /**
     * Returns the rate in percent such as 8.1.
     *
     * @return NumberInterface
     */
    public function rate(): NumberInterface
    {
        return new Number('0');
    }

    /**
     * Returns the identity built from the id and the rate: '0|0', as the rate is always zero.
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
     * Returns the taxes this tax is made of, empty as it is a single tax.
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
     * Returns the taxable amount of the specified tax: the net, as it is a single tax.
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
     * Returns the object as array.
     *
     * @return array<string, mixed>
     */
    public function toArray(): array
    {
        return [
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