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

use Tobento\Service\Money\Exception\InvalidArgumentException;
use Tobento\Service\Money\Exception\InvalidNumberException;
use Tobento\Service\Money\Exception\TaxBreakdownCreateException;
use Tobento\Service\Money\Number\NumberFactory;
use Tobento\Service\Money\Number\NumberFactoryInterface;
use Tobento\Service\Money\Number\NumberInterface;
use Tobento\Service\Money\Price\LinePricesInterface;
use Tobento\Service\Money\Tax\TaxFactory;
use Tobento\Service\Money\Tax\TaxFactoryInterface;
use Tobento\Service\Money\Tax\TaxInterface;

/**
 * Creates tax breakdowns, e.g. from a stored breakdown or from stored tax lines.
 */
class TaxBreakdownFactory implements TaxBreakdownFactoryInterface
{
    /**
     * Create a new TaxBreakdownFactory.
     *
     * @param TaxFactoryInterface $taxFactory Used to create the stored taxes and parent taxes.
     * @param NumberFactoryInterface $numberFactory
     */
    public function __construct(
        protected TaxFactoryInterface $taxFactory = new TaxFactory(),
        protected NumberFactoryInterface $numberFactory = new NumberFactory(),
    ) {}

    /**
     * Create a new TaxBreakdown from items.
     *
     * @param string $currencyKey
     * @param TaxBreakdownItemInterface ...$items One per tax.
     * @return TaxBreakdownInterface
     * @throws TaxBreakdownCreateException If two items have the same tax.
     */
    public function createTaxBreakdown(string $currencyKey, TaxBreakdownItemInterface ...$items): TaxBreakdownInterface
    {
        try {
            return new TaxBreakdown($currencyKey, ...$items);
        } catch (InvalidArgumentException $e) {
            throw new TaxBreakdownCreateException(message: $e->getMessage(), previous: $e);
        }
    }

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
    public function createTaxBreakdownFromArray(array $breakdown): TaxBreakdownInterface
    {
        try {
            $currencyKey = $breakdown['currency_key'] ?? null;

            if (!is_string($currencyKey) || trim($currencyKey) === '') {
                throw new InvalidArgumentException('Tax breakdown requires a currency_key');
            }

            $items = $breakdown['items'] ?? [];

            if (!is_array($items)) {
                throw new InvalidArgumentException('Tax breakdown items must be an array');
            }

            $created = [];

            foreach ($items as $item) {
                if (!is_array($item) || !is_array($item['tax'] ?? null)) {
                    throw new InvalidArgumentException('Tax breakdown item requires a tax');
                }

                $parent = $item['parent'] ?? null;

                if ($parent !== null && !is_array($parent)) {
                    throw new InvalidArgumentException('Tax breakdown item parent must be an array or null');
                }

                $created[] = new TaxBreakdownItem(
                    tax: $this->taxFactory->createTaxFromArray($item['tax']),
                    net: $this->number($item, 'net'),
                    gross: $this->number($item, 'gross'),
                    parent: $parent === null ? null : $this->parent($parent),
                );
            }

            return $this->createTaxBreakdown($currencyKey, ...$created);
        } catch (InvalidArgumentException $e) {
            // with the given data, e.g. to log which stored data is invalid:
            throw new TaxBreakdownCreateException(data: $breakdown, message: $e->getMessage(), previous: $e);
        }
    }

    /**
     * Create a new TaxBreakdown from tax line prices such as TaxBreakdownInterface::toLinePrices()
     * or stored tax totals: the tax, net and gross of each price, the parent tax from meta['tax_parent'].
     *
     * @param LinePricesInterface $linePrices
     * @param string $currencyKey The currency of the prices, also for empty line prices.
     * @return TaxBreakdownInterface
     * @throws TaxBreakdownCreateException If a price has another currency or a parent snapshot is invalid.
     */
    public function createTaxBreakdownFromLinePrices(LinePricesInterface $linePrices, string $currencyKey): TaxBreakdownInterface
    {
        try {
            $created = [];

            foreach ($linePrices as $price) {
                if ($price->currencyKey() !== $currencyKey) {
                    throw new InvalidArgumentException(sprintf(
                        'Tax breakdown price currency [%s] is not [%s]',
                        $price->currencyKey(),
                        $currencyKey,
                    ));
                }

                $taxParent = $price->metaValue(key: 'tax_parent');

                if ($taxParent !== null && !is_array($taxParent)) {
                    throw new InvalidArgumentException('Tax breakdown price meta tax_parent must be an array or null');
                }

                $created[] = new TaxBreakdownItem(
                    tax: $price->tax(),
                    net: $price->net(),
                    gross: $price->gross(),
                    parent: $taxParent === null ? null : $this->parent($taxParent),
                );
            }

            return $this->createTaxBreakdown($currencyKey, ...$created);
        } catch (TaxBreakdownCreateException $e) {
            throw $e;
        } catch (InvalidArgumentException $e) {
            throw new TaxBreakdownCreateException(message: $e->getMessage(), previous: $e);
        }
    }

    /**
     * Returns the parent tax from its snapshot.
     *
     * @param array<array-key, mixed> $parent
     * @return TaxInterface
     */
    protected function parent(array $parent): TaxInterface
    {
        $tax = $this->taxFactory->createTaxFromArray($parent);

        if (!$tax->hasTaxes()) {
            throw new InvalidArgumentException('Tax breakdown parent must be a tax with taxes');
        }

        return $tax;
    }

    /**
     * Returns the number of the key.
     *
     * @param array<array-key, mixed> $array
     * @param string $key
     * @return NumberInterface
     */
    protected function number(array $array, string $key): NumberInterface
    {
        $value = $array[$key] ?? null;

        if (!$value instanceof NumberInterface && !is_string($value) && !is_int($value)) {
            throw new InvalidNumberException($value, sprintf('Invalid number for [%s]', $key));
        }

        return $this->numberFactory->createNumber($value);
    }
}