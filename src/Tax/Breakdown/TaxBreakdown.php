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

use ArrayIterator;
use Tobento\Service\Money\Exception\InvalidArgumentException;
use Tobento\Service\Money\Number\Number;
use Tobento\Service\Money\Number\NumberInterface;
use Tobento\Service\Money\Price\LinePrices;
use Tobento\Service\Money\Price\LinePricesInterface;
use Tobento\Service\Money\Price\Price;
use Traversable;

/**
 * The amounts per tax such as for an invoice.
 */
class TaxBreakdown implements TaxBreakdownInterface
{
    /**
     * @var array<string, TaxBreakdownItemInterface>
     */
    protected array $items = [];

    /**
     * Create a new TaxBreakdown.
     *
     * @param string $currencyKey
     * @param TaxBreakdownItemInterface ...$items One per tax, see TaxBreakdownItemInterface::key().
     * @throws InvalidArgumentException If two items have the same key, e.g. the same tax twice.
     */
    public function __construct(
        protected string $currencyKey,
        TaxBreakdownItemInterface ...$items,
    ) {
        foreach ($items as $item) {
            $key = $item->key();

            // not silently replaced, the amounts of the first item would be missing in the totals:
            if (isset($this->items[$key])) {
                throw new InvalidArgumentException(sprintf('Duplicate tax breakdown item [%s]', $key));
            }

            $this->items[$key] = $item;
        }
    }

    /**
     * Returns the currency key of the amounts.
     *
     * @return string
     */
    public function currencyKey(): string
    {
        return $this->currencyKey;
    }

    /**
     * Returns all items indexed by their key (TaxBreakdownItemInterface::key()).
     *
     * @return array<string, TaxBreakdownItemInterface>
     */
    public function all(): array
    {
        return $this->items;
    }

    /**
     * Returns the total net amount of all items, the net of a tax with taxes counted once
     * (its first tax, as its taxes share the net).
     *
     * @return NumberInterface
     */
    public function net(): NumberInterface
    {
        $net = new Number('0');
        $seen = [];

        foreach ($this->items as $item) {
            if ($item->parent() !== null) {
                $key = $item->parent()->identity();

                if (isset($seen[$key])) {
                    continue;
                }

                $seen[$key] = true;
            }

            $net = $net->plus($item->net());
        }

        return $net;
    }

    /**
     * Returns the total gross amount: net plus the tax amounts.
     *
     * @return NumberInterface
     */
    public function gross(): NumberInterface
    {
        return $this->net()->plus($this->taxAmount());
    }

    /**
     * Returns the total tax amount of all items.
     *
     * @return NumberInterface
     */
    public function taxAmount(): NumberInterface
    {
        return $this->sum(fn (TaxBreakdownItemInterface $item): NumberInterface => $item->taxAmount());
    }

    /**
     * Returns the items as line prices of type 'tax', e.g. to store them as order totals:
     * the tax of the item, the net it is calculated on and the gross (net plus tax).
     * For a tax of another tax (e.g. GST of a combined tax) the parent tax snapshot is in meta['tax_parent'].
     *
     * @return LinePricesInterface
     */
    public function toLinePrices(): LinePricesInterface
    {
        $prices = [];

        foreach ($this->items as $item) {
            $prices[] = new Price(
                gross: $item->gross(),
                net: $item->net(),
                currencyKey: $this->currencyKey(),
                tax: $item->tax(),
                type: 'tax',
                meta: $item->parent() === null ? [] : ['tax_parent' => $item->parent()->toArray()],
            );
        }

        return new LinePrices(prices: $prices);
    }

    /**
     * Returns the breakdown as array, e.g. to store it with an order:
     * the currency key and the items (TaxBreakdownItemInterface::toArray()).
     *
     * @return array{currency_key: string, items: array<int, array<string, mixed>>}
     */
    public function toArray(): array
    {
        return [
            'currency_key' => $this->currencyKey(),
            'items' => array_values(array_map(
                fn (TaxBreakdownItemInterface $item): array => $item->toArray(),
                $this->all(),
            )),
        ];
    }

    /**
     * Returns the breakdown as array for json.
     *
     * @return array{currency_key: string, items: array<int, array<string, mixed>>}
     */
    public function jsonSerialize(): array
    {
        return $this->toArray();
    }

    /**
     * Returns the number of items.
     *
     * @return int
     */
    public function count(): int
    {
        return count($this->items);
    }

    /**
     * Returns an iterator for the items.
     *
     * @return Traversable<string, TaxBreakdownItemInterface>
     */
    public function getIterator(): Traversable
    {
        return new ArrayIterator($this->items);
    }

    /**
     * Returns the sum of the amounts.
     *
     * @param callable(TaxBreakdownItemInterface): NumberInterface $amount
     * @return NumberInterface
     */
    protected function sum(callable $amount): NumberInterface
    {
        $sum = new Number('0');

        foreach ($this->items as $item) {
            $sum = $sum->plus($amount($item));
        }

        return $sum;
    }
}