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
use Tobento\Service\Money\Number\NumberInterface;

/**
 * Tax
 */
class Tax implements TaxInterface
{
    /**
     * Create a new Tax.
     *
     * @param int|string $id
     * @param NumberInterface $rate The rate in percent such as 8.1, zero or more.
     * @param string $name
     * @throws InvalidArgumentException If the rate is negative.
     */
    public function __construct(
        protected int|string $id,
        protected NumberInterface $rate,
        protected string $name = '',
    ) {
        // no tax has a negative rate, e.g. a typo would make every gross lower than its net:
        if ($rate->isNegative()) {
            throw new InvalidArgumentException(sprintf('Tax rate [%s] must not be negative', $rate->value()));
        }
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
     * Returns the rate in percent such as 8.1.
     *
     * @return NumberInterface
     */
    public function rate(): NumberInterface
    {
        return $this->rate;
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
     * Returns the name.
     *
     * @return string
     */
    public function name(): string
    {
        return $this->name;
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