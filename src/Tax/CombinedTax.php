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

use Tobento\Service\Money\Exception\InvalidArgumentException;
use Tobento\Service\Money\Number\Number;
use Tobento\Service\Money\Number\NumberInterface;

/**
 * Several taxes on one price combined into one tax, e.g. Canada GST 5% + PST 7% = 12%.
 * rate() returns the combined rate, so prices calculate net and gross as with a single tax;
 * taxes() returns the taxes it is combined from, listed separately in the tax breakdown.
 * A compound tax is calculated on the net plus the previous taxes (tax on tax), the others on the net,
 * see taxableAmount().
 */
class CombinedTax implements TaxInterface
{
    /**
     * @var TaxesInterface
     */
    protected TaxesInterface $taxes;

    /**
     * @var array<int|string, true> The ids of the compound taxes as keys, so 1 and '1' are the same id as in Taxes.
     */
    protected array $compound = [];

    /**
     * @var null|string
     */
    protected null|string $name = null;

    /**
     * Create a new CombinedTax, e.g. new CombinedTax(1, $gst, $pst).
     *
     * @param int|string $id The tax id, e.g. the tax class id (the tax_id of prices).
     * @param TaxInterface ...$taxes The taxes in order, at least one, unique ids, no combined or null taxes.
     * @throws InvalidArgumentException
     */
    public function __construct(
        protected int|string $id,
        TaxInterface ...$taxes,
    ) {
        if (empty($taxes)) {
            throw new InvalidArgumentException('Combined tax requires at least one tax');
        }

        $ids = [];

        foreach ($taxes as $tax) {
            if ($tax->hasTaxes() || $tax instanceof NullTax) {
                throw new InvalidArgumentException('Combined tax must not contain combined or null taxes');
            }

            // as keys, so 1 and '1' are the same id, as Taxes would replace the first:
            if (isset($ids[$tax->id()])) {
                throw new InvalidArgumentException(sprintf('Combined tax ids must be unique, [%s] given twice', $tax->id()));
            }

            $ids[$tax->id()] = true;
        }

        $this->taxes = new Taxes(...$taxes);
    }

    /**
     * Returns a new instance with the taxes of the specified ids calculated on the net plus the previous taxes,
     * e.g. withCompound('qst'). Replaces the compound taxes set before.
     *
     * @param int|string ...$ids The ids of the compound taxes.
     * @return static
     * @throws InvalidArgumentException If an id is not one of the taxes.
     */
    public function withCompound(int|string ...$ids): static
    {
        foreach ($ids as $id) {
            if (!$this->taxes()->has($id)) {
                throw new InvalidArgumentException(sprintf('Combined tax has no tax with the id [%s]', $id));
            }
        }

        $new = clone $this;
        $new->compound = [];

        // as keys, so withCompound('2') applies to the tax with the id 2:
        foreach ($ids as $id) {
            $new->compound[$id] = true;
        }

        return $new;
    }

    /**
     * Returns a new instance with the specified name, null for the tax names joined.
     *
     * @param null|string $name
     * @return static
     */
    public function withName(null|string $name): static
    {
        $new = clone $this;
        $new->name = $name;
        return $new;
    }

    /**
     * Returns the id.
     *
     * @return int|string
     */
    public function id(): int|string
    {
        return $this->id;
    }

    /**
     * Returns the combined rate in percent: the effective rate on the net, the tax amounts of all taxes
     * on a net of 100. Without compound taxes the sum of the rates (GST 5 + PST 10 = 15); with a compound tax
     * more than the sum, as it is calculated on the net plus the previous taxes (GST 5 + PST 10 compound = 15.5).
     *
     * @return NumberInterface
     */
    public function rate(): NumberInterface
    {
        return $this->calculateRate();
    }

    /**
     * Returns the identity built from the id and the rate, e.g. '1|8.1'.
     * Taxes with the same identity are the same tax, e.g. summed up in the tax breakdown.
     * The same tax with another rate, e.g. after a rate change, has another identity.
     *
     * @return string
     */
    public function identity(): string
    {
        $rate = $this->rate()->value();

        // without trailing zeros, so 8.10 is the same rate as 8.1:
        $rate = str_contains($rate, '.') ? rtrim(rtrim($rate, '0'), '.') : $rate;

        return $this->id().'|'.$rate;
    }

    /**
     * Returns the name, by default the tax names joined.
     *
     * @return string
     */
    public function name(): string
    {
        if ($this->name !== null) {
            return $this->name;
        }

        $names = array_filter(array_map(fn (TaxInterface $tax): string => $tax->name(), $this->taxes()->all()));

        return implode(' + ', $names);
    }

    /**
     * Returns the taxes the tax is combined from, in order.
     *
     * @return TaxesInterface
     */
    public function taxes(): TaxesInterface
    {
        return $this->taxes;
    }

    /**
     * Returns true as the tax is made of other taxes.
     *
     * @return bool
     */
    public function hasTaxes(): bool
    {
        return true;
    }

    /**
     * Returns true if the specified tax is calculated on the net plus the previous taxes (tax on tax),
     * otherwise false (on the net).
     *
     * @param TaxInterface $tax One of the taxes.
     * @return bool
     */
    public function isCompound(TaxInterface $tax): bool
    {
        return isset($this->compound[$tax->id()]);
    }

    /**
     * Returns the taxable amount of the specified tax: the net plus the previous taxes for a compound tax,
     * otherwise the net.
     *
     * @param TaxInterface $tax One of the taxes.
     * @param NumberInterface $net
     * @param NumberInterface $previous The sum of the tax amounts before it.
     * @return NumberInterface
     */
    public function taxableAmount(TaxInterface $tax, NumberInterface $net, NumberInterface $previous): NumberInterface
    {
        return $this->isCompound($tax) ? $net->plus($previous) : $net;
    }

    /**
     * Returns the object as array, with type 'combined' and the taxes. The rate is calculated
     * from the taxes, it is included for reading only.
     *
     * @return array<string, mixed>
     */
    public function toArray(): array
    {
        return [
            'type' => 'combined',
            'id' => $this->id(),
            'rate' => $this->rate()->value(),
            'name' => $this->name(),
            'taxes' => array_map(
                fn (TaxInterface $tax): array => [...$tax->toArray(), 'compound' => $this->isCompound($tax)],
                array_values($this->taxes()->all()),
            ),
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

    /**
     * Returns the combined rate.
     *
     * @return NumberInterface
     */
    protected function calculateRate(): NumberInterface
    {
        // the tax amounts on a net of 100 are the rates in percent:
        $net = new Number('100');
        $rate = new Number('0');

        foreach ($this->taxes() as $tax) {
            $taxable = $this->taxableAmount($tax, $net, $rate);
            $rate = $rate->plus($taxable->multiply($tax->rate())->divide('100'));
        }

        return $rate;
    }
}