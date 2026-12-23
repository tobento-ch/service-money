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

use Countable;
use IteratorAggregate;
use JsonSerializable;
use Tobento\Service\Money\Number\NumberInterface;
use Tobento\Service\Money\Price\LinePricesInterface;

/**
 * The amounts per tax such as for an invoice.
 *
 * @extends IteratorAggregate<string, TaxBreakdownItemInterface>
 */
interface TaxBreakdownInterface extends IteratorAggregate, Countable, JsonSerializable
{
    /**
     * Returns the currency key of the amounts.
     *
     * @return string
     */
    public function currencyKey(): string;

    /**
     * Returns all items indexed by their key (TaxBreakdownItemInterface::key()).
     *
     * @return array<string, TaxBreakdownItemInterface>
     */
    public function all(): array;

    /**
     * Returns the total net amount of all items, the net of a tax with taxes counted once.
     *
     * @return NumberInterface
     */
    public function net(): NumberInterface;

    /**
     * Returns the total gross amount: net plus the tax amounts.
     *
     * @return NumberInterface
     */
    public function gross(): NumberInterface;

    /**
     * Returns the total tax amount of all items.
     *
     * @return NumberInterface
     */
    public function taxAmount(): NumberInterface;

    /**
     * Returns the items as line prices of type 'tax', e.g. to store them as order totals:
     * the tax of the item, the net it is calculated on and the gross (net plus tax).
     * For a tax of another tax (e.g. GST of a combined tax) the parent tax snapshot is in meta['tax_parent'].
     *
     * @return LinePricesInterface
     */
    public function toLinePrices(): LinePricesInterface;

    /**
     * Returns the breakdown as array, e.g. to store it with an order:
     * the currency key and the items (TaxBreakdownItemInterface::toArray()).
     *
     * @return array{currency_key: string, items: array<int, array<string, mixed>>}
     */
    public function toArray(): array;
}