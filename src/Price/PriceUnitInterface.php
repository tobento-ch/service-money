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

use Tobento\Service\Money\Number\NumberInterface;
use JsonSerializable;

/**
 * The unit a price is shown per, e.g. a pallet with 168 rolls shown per 1 roll,
 * or a pack with 250 g shown per 100 g. Used by PriceCalculator::unitPrice().
 */
interface PriceUnitInterface extends JsonSerializable
{
    /**
     * Returns how much of the measured unit is in one sales unit, e.g. 168 (rolls) or 250 (g).
     *
     * @return NumberInterface
     */
    public function size(): NumberInterface;

    /**
     * Returns per how much the unit price is shown, e.g. 1 (per roll) or 100 (per 100 g).
     *
     * @return NumberInterface
     */
    public function per(): NumberInterface;

    /**
     * Returns the label of the measured unit such as 'Rolle', 'g' or 'm',
     * the text in the current language or a key the app translates.
     *
     * @return string
     */
    public function label(): string;

    /**
     * Returns true if both units are the same, otherwise false.
     *
     * @param PriceUnitInterface $unit
     * @return bool
     */
    public function equals(PriceUnitInterface $unit): bool;

    /**
     * Returns the unit as array.
     *
     * @return array{size: string, per: string, label: string}
     */
    public function toArray(): array;
}