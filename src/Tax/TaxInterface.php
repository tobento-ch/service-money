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

use Tobento\Service\Money\Number\NumberInterface;
use JsonSerializable;

/**
 * TaxInterface
 */
interface TaxInterface extends JsonSerializable
{
    /**
     * Returns the id.
     *
     * @return int|string
     */
    public function id(): int|string;

    /**
     * Returns the rate in percent such as 8.1.
     *
     * @return NumberInterface
     */
    public function rate(): NumberInterface;

    /**
     * Returns the identity built from the id and the rate, e.g. '1|8.1'.
     * Taxes with the same identity are the same tax, e.g. summed up in the tax breakdown.
     * The same tax with another rate, e.g. after a rate change, has another identity.
     *
     * @return string
     */
    public function identity(): string;

    /**
     * Returns the name.
     *
     * @return string
     */
    public function name(): string;

    /**
     * Returns the taxes this tax is made of, in order, or empty for a single tax.
     *
     * @return TaxesInterface
     */
    public function taxes(): TaxesInterface;

    /**
     * Returns true if the tax is made of other taxes, otherwise false.
     *
     * @return bool
     */
    public function hasTaxes(): bool;

    /**
     * Returns the taxable amount of the specified tax: the amount it is calculated on, from the net
     * and the sum of the tax amounts before it. For a single tax the net; for a tax made of taxes
     * the tax decides, e.g. a compound tax on the net plus the previous taxes.
     * Used by the tax breakdown strategies, so they work with any tax.
     *
     * @param TaxInterface $tax One of taxes(), or the tax itself for a single tax.
     * @param NumberInterface $net
     * @param NumberInterface $previous The sum of the tax amounts before it.
     * @return NumberInterface
     */
    public function taxableAmount(TaxInterface $tax, NumberInterface $net, NumberInterface $previous): NumberInterface;

    /**
     * Returns the object as array.
     *
     * @return array<string, mixed>
     */
    public function toArray(): array;
}