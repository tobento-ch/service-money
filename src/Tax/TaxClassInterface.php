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

use JsonSerializable;

/**
 * A tax class such as 'normal' or 'reduced'. Prices store the class id as 'tax_id',
 * the TaxResolver finds the rate per class for a location.
 */
interface TaxClassInterface extends JsonSerializable
{
    /**
     * Returns the id, used as 'tax_id' on prices and 'class_id' on tax rates.
     *
     * @return int|string
     */
    public function id(): int|string;

    /**
     * Returns the key such as 'normal'.
     *
     * @return string
     */
    public function key(): string;

    /**
     * Returns the name such as 'Normal', used as tax name if the rate has none.
     *
     * @return string
     */
    public function name(): string;

    /**
     * Returns true if the class is active, otherwise false. Rates of inactive classes are not used.
     *
     * @return bool
     */
    public function active(): bool;

    /**
     * Returns the priority, e.g. for the order in a select.
     *
     * @return int
     */
    public function priority(): int;

    /**
     * Returns the object as array.
     *
     * @return array{id: int|string, key: string, name: string, active: bool, priority: int}
     */
    public function toArray(): array;
}