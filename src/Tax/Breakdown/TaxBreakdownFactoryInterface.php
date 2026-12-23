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

use Tobento\Service\Money\Exception\TaxBreakdownCreateException;
use Tobento\Service\Money\Price\LinePricesInterface;

/**
 * TaxBreakdownFactoryInterface
 */
interface TaxBreakdownFactoryInterface
{
    /**
     * Create a new TaxBreakdown from items.
     *
     * @param string $currencyKey
     * @param TaxBreakdownItemInterface ...$items One per tax.
     * @return TaxBreakdownInterface
     * @throws TaxBreakdownCreateException If two items have the same tax.
     */
    public function createTaxBreakdown(string $currencyKey, TaxBreakdownItemInterface ...$items): TaxBreakdownInterface;

    /**
     * Create a new TaxBreakdown from an array such as a stored breakdown (TaxBreakdownInterface::toArray()):
     *
     * ['currency_key' => 'CHF', 'items' => [
     *     ['tax' => ['id' => 1, 'rate' => '8.1', 'name' => 'MWST 8.1%'], 'parent' => null, 'net' => '36.08', 'gross' => '39.00'],
     * ]]
     *
     * The taxes and parent taxes are created by the tax factory; a stored tax_amount is not used.
     *
     * @param array<array-key, mixed> $breakdown
     * @return TaxBreakdownInterface
     * @throws TaxBreakdownCreateException
     */
    public function createTaxBreakdownFromArray(array $breakdown): TaxBreakdownInterface;

    /**
     * Create a new TaxBreakdown from tax line prices such as TaxBreakdownInterface::toLinePrices()
     * or stored tax totals: the tax, net and gross of each price, the parent tax from meta['tax_parent'].
     *
     * @param LinePricesInterface $linePrices
     * @param string $currencyKey The currency of the prices, also for empty line prices.
     * @return TaxBreakdownInterface
     * @throws TaxBreakdownCreateException If a price has another currency or a parent snapshot is invalid.
     */
    public function createTaxBreakdownFromLinePrices(LinePricesInterface $linePrices, string $currencyKey): TaxBreakdownInterface;
}