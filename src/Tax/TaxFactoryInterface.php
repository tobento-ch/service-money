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

use Tobento\Service\Money\Exception\TaxCreateException;
use Tobento\Service\Money\Number\NumberInterface;

/**
 * TaxFactoryInterface
 */
interface TaxFactoryInterface
{
    /**
     * Create a new tax.
     *
     * @param int|string $id
     * @param NumberInterface|string|int $rate The rate in percent such as 8.1.
     * @param string $name
     * @return TaxInterface
     * @throws TaxCreateException
     */
    public function createTax(int|string $id, NumberInterface|string|int $rate, string $name = ''): TaxInterface;

    /**
     * Create a new tax made of the specified taxes, in order, e.g. GST + PST.
     *
     * @param int|string $id
     * @param TaxesInterface $taxes The taxes in order, at least one.
     * @param array<int, int|string> $compound The ids of the taxes calculated on the net plus the previous taxes.
     * @param null|string $name Null for the tax names joined.
     * @return TaxInterface
     * @throws TaxCreateException
     */
    public function createTaxFromTaxes(
        int|string $id,
        TaxesInterface $taxes,
        array $compound = [],
        null|string $name = null,
    ): TaxInterface;

    /**
     * Create a new tax from an array such as a stored tax snapshot (TaxInterface::toArray()):
     *
     * ['id' => 1, 'rate' => '8.1', 'name' => 'MWST 8.1%'] // type 'tax' (default)
     * ['type' => 'combined', 'id' => 1, 'name' => 'GST + PST', 'taxes' => [
     *     ['id' => 'gst', 'rate' => '5', 'name' => 'GST 5%'],
     *     ['id' => 'pst', 'rate' => '7', 'name' => 'PST 7%', 'compound' => false],
     * ]]
     *
     * Without an id, with the id 0, or a tax without a rate, it is no tax (NullTax).
     * The type 'mixed' is the tax of a sum with different taxes (MixedTax).
     *
     * @param array<array-key, mixed> $tax
     * @return TaxInterface
     * @throws TaxCreateException
     */
    public function createTaxFromArray(array $tax): TaxInterface;
}