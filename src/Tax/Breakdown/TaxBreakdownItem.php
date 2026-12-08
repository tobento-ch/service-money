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

use Tobento\Service\Money\Number\NumberInterface;
use Tobento\Service\Money\Tax\TaxInterface;

/**
 * The amounts of one tax in a tax breakdown.
 */
class TaxBreakdownItem implements TaxBreakdownItemInterface
{
    /**
     * Create a new TaxBreakdownItem.
     *
     * @param TaxInterface $tax
     * @param NumberInterface $net
     * @param NumberInterface $gross
     * @param null|TaxInterface $parent The tax the tax is one of (a tax with taxes), null for a single tax.
     */
    public function __construct(
        protected TaxInterface $tax,
        protected NumberInterface $net,
        protected NumberInterface $gross,
        protected null|TaxInterface $parent = null,
    ) {}

    /**
     * Returns the tax.
     *
     * @return TaxInterface
     */
    public function tax(): TaxInterface
    {
        return $this->tax;
    }

    /**
     * Returns the tax the item's tax is one of (a tax with taxes, e.g. a combined tax), or null for a single tax.
     *
     * @return null|TaxInterface
     */
    public function parent(): null|TaxInterface
    {
        return $this->parent;
    }

    /**
     * Returns the key of the item in the tax breakdown: the tax identity, e.g. '1|8.1',
     * for a tax of another tax (e.g. of a combined tax) prefixed with the parent identity, e.g. '5|12>1|5'.
     *
     * @return string
     */
    public function key(): string
    {
        $identity = $this->tax()->identity();

        return $this->parent() === null ? $identity : $this->parent()->identity().'>'.$identity;
    }

    /**
     * Returns the net amount the tax is calculated on (for compound taxes the net plus the previous taxes).
     *
     * @return NumberInterface
     */
    public function net(): NumberInterface
    {
        return $this->net;
    }

    /**
     * Returns the gross amount.
     *
     * @return NumberInterface
     */
    public function gross(): NumberInterface
    {
        return $this->gross;
    }

    /**
     * Returns the tax amount: gross minus net.
     *
     * @return NumberInterface
     */
    public function taxAmount(): NumberInterface
    {
        return $this->gross()->minus($this->net());
    }

    /**
     * Returns the item as array, e.g. to store it: the tax and parent tax snapshots and the amounts
     * (tax_amount for reading only, it is gross minus net).
     *
     * @return array<string, mixed>
     */
    public function toArray(): array
    {
        return [
            'tax' => $this->tax()->toArray(),
            'parent' => $this->parent()?->toArray(),
            'net' => $this->net()->value(),
            'gross' => $this->gross()->value(),
            'tax_amount' => $this->taxAmount()->value(),
        ];
    }

    /**
     * Returns the item as array for json.
     *
     * @return array<string, mixed>
     */
    public function jsonSerialize(): array
    {
        return $this->toArray();
    }
}