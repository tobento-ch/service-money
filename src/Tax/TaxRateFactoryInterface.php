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

use Tobento\Service\Money\Exception\TaxRateCreateException;
use Tobento\Service\Money\Number\NumberInterface;

/**
 * TaxRateFactoryInterface
 */
interface TaxRateFactoryInterface
{
    /**
     * Create a new TaxRate.
     *
     * @param int|string $classId
     * @param NumberInterface|string|int|float $rate
     * @param null|string $countryKey
     * @param null|string $stateKey
     * @param null|string $postcode
     * @param int $priority
     * @param string $name
     * @param bool $active
     * @param string $key
     * @param bool $stack
     * @param bool $compound
     * @return TaxRateInterface
     * @throws TaxRateCreateException
     */
    public function createTaxRate(
        int|string $classId,
        NumberInterface|string|int|float $rate,
        null|string $countryKey = null,
        null|string $stateKey = null,
        null|string $postcode = null,
        int $priority = 0,
        string $name = '',
        bool $active = true,
        string $key = '',
        bool $stack = false,
        bool $compound = false,
    ): TaxRateInterface;

    /**
     * Create a new TaxRate from an array such as stored tax rates:
     *
     * [
     *     'class_id' => 1,
     *     'rate' => '8.1',
     *     'country_key' => 'CH', // empty for all
     *     'state_key' => null,
     *     'postcode' => null, // '8001', '80*', '8000-8999', comma separated
     *     'priority' => 0,
     *     'name' => 'MWST 8.1%',
     *     'active' => true,
     *     'key' => 'gst',
     *     'stack' => false, // true: applies in addition to the winning rate (e.g. PST on top of GST)
     *     'compound' => false, // true: a stacked rate calculated on the net plus the previous taxes
     * ]
     *
     * @param array<string, mixed> $rate
     * @return TaxRateInterface
     * @throws TaxRateCreateException
     */
    public function createTaxRateFromArray(array $rate): TaxRateInterface;
}