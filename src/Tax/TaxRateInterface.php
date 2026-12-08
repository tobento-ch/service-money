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

use Tobento\Service\Money\Number\NumberInterface;
use JsonSerializable;

/**
 * A tax rate of a tax class for a location.
 */
interface TaxRateInterface extends JsonSerializable
{
    /**
     * Returns the tax class id the rate belongs to, the tax_id of prices.
     *
     * @return int|string
     */
    public function classId(): int|string;

    /**
     * Returns the rate in percent such as 8.1.
     *
     * @return NumberInterface
     */
    public function rate(): NumberInterface;

    /**
     * Returns the country key or null for all countries.
     *
     * @return null|string
     */
    public function countryKey(): null|string;

    /**
     * Returns the state key or null for all states.
     *
     * @return null|string
     */
    public function stateKey(): null|string;

    /**
     * Returns the postcodes or null for all postcodes. Comma separated, each exact ('8001'),
     * with wildcard ('80*') or a range ('8000-8999').
     *
     * @return null|string
     */
    public function postcode(): null|string;

    /**
     * Returns the priority.
     *
     * @return int
     */
    public function priority(): int;

    /**
     * Returns the name such as 'MWST 8.1%'.
     *
     * @return string
     */
    public function name(): string;

    /**
     * Returns the key such as 'gst', used as id of the tax if the rate is a component of a combined tax.
     *
     * @return string
     */
    public function key(): string;

    /**
     * Returns true if the rate applies in addition to the winning rate of the class (stacked taxes such as GST + PST), otherwise false.
     *
     * @return bool
     */
    public function stack(): bool;

    /**
     * Returns true if the stacked rate is calculated on the net plus the previous taxes (tax on tax), otherwise false.
     *
     * @return bool
     */
    public function compound(): bool;

    /**
     * Returns true if the rate is active, otherwise false.
     *
     * @return bool
     */
    public function active(): bool;

    /**
     * Returns true if the rate is active and matches the location, otherwise false.
     *
     * @param TaxLocation $location
     * @return bool
     */
    public function matches(TaxLocation $location): bool;

    /**
     * Returns how specific the rate is: 1 for each of country, state and postcode set.
     *
     * @return int
     */
    public function specificity(): int;

    /**
     * Returns the rate as tax for prices.
     *
     * @return TaxInterface
     */
    public function toTax(): TaxInterface;

    /**
     * Returns the rate as an array with the keys of createTaxRateFromArray(), e.g. to store it.
     *
     * @return array<string, mixed>
     */
    public function toArray(): array;
}