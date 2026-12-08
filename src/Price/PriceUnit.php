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

namespace Tobento\Service\Money\Price;

use Tobento\Service\Money\Exception\InvalidArgumentException;
use Tobento\Service\Money\Number\NumberInterface;

/**
 * PriceUnit
 */
class PriceUnit implements PriceUnitInterface
{
    /**
     * Create a new PriceUnit.
     *
     * @param NumberInterface $size How much of the measured unit is in one sales unit, e.g. 168 (rolls).
     * @param NumberInterface $per Per how much the unit price is shown, e.g. 1 (per roll) or 100 (per 100 g).
     * @param string $label The label of the measured unit such as 'Rolle' or 'g'.
     * @throws InvalidArgumentException If size or per is not greater than zero.
     */
    public function __construct(
        protected NumberInterface $size,
        protected NumberInterface $per,
        protected string $label = '',
    ) {
        if (!$size->isPositive()) {
            throw new InvalidArgumentException(sprintf('Price unit size [%s] must be greater than zero', $size->value()));
        }

        if (!$per->isPositive()) {
            throw new InvalidArgumentException(sprintf('Price unit per [%s] must be greater than zero', $per->value()));
        }
    }

    /**
     * Returns how much of the measured unit is in one sales unit, e.g. 168 (rolls) or 250 (g).
     *
     * @return NumberInterface
     */
    public function size(): NumberInterface
    {
        return $this->size;
    }

    /**
     * Returns per how much the unit price is shown, e.g. 1 (per roll) or 100 (per 100 g).
     *
     * @return NumberInterface
     */
    public function per(): NumberInterface
    {
        return $this->per;
    }

    /**
     * Returns the label of the measured unit such as 'Rolle', 'g' or 'm',
     * the text in the current language or a key the app translates.
     *
     * @return string
     */
    public function label(): string
    {
        return $this->label;
    }

    /**
     * Returns true if both units are the same, otherwise false.
     *
     * @param PriceUnitInterface $unit
     * @return bool
     */
    public function equals(PriceUnitInterface $unit): bool
    {
        return $this->size()->equals($unit->size())
            && $this->per()->equals($unit->per())
            && $this->label() === $unit->label();
    }

    /**
     * Returns the unit as array.
     *
     * @return array{size: string, per: string, label: string}
     */
    public function toArray(): array
    {
        return [
            'size' => $this->size()->value(),
            'per' => $this->per()->value(),
            'label' => $this->label(),
        ];
    }

    /**
     * Returns the unit as array for json.
     *
     * @return array{size: string, per: string, label: string}
     */
    public function jsonSerialize(): array
    {
        return $this->toArray();
    }
}