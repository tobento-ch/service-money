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

namespace Tobento\Service\Money\Tax\Breakdown;

use JsonSerializable;
use Tobento\Service\Money\Number\NumberInterface;
use Tobento\Service\Money\Tax\TaxInterface;

/**
 * The amounts of one tax in a tax breakdown.
 */
interface TaxBreakdownItemInterface extends JsonSerializable
{
    /**
     * Returns the tax.
     *
     * @return TaxInterface
     */
    public function tax(): TaxInterface;

    /**
     * Returns the tax the item's tax is one of (a tax with taxes, e.g. a combined tax), or null for a single tax.
     *
     * @return null|TaxInterface
     */
    public function parent(): null|TaxInterface;

    /**
     * Returns the key of the item in the tax breakdown: the tax identity, e.g. '1|8.1',
     * for a tax of another tax (e.g. of a combined tax) prefixed with the parent identity, e.g. '5|12>1|5'.
     *
     * @return string
     */
    public function key(): string;

    /**
     * Returns the net amount the tax is calculated on (for compound taxes the net plus the previous taxes).
     *
     * @return NumberInterface
     */
    public function net(): NumberInterface;

    /**
     * Returns the gross amount.
     *
     * @return NumberInterface
     */
    public function gross(): NumberInterface;

    /**
     * Returns the tax amount: gross minus net.
     *
     * @return NumberInterface
     */
    public function taxAmount(): NumberInterface;

    /**
     * Returns the item as array, e.g. to store it: the tax and parent tax snapshots and the amounts
     * (tax_amount for reading only, it is gross minus net).
     *
     * @return array<string, mixed>
     */
    public function toArray(): array;
}