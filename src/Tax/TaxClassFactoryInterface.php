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

use Tobento\Service\Money\Exception\TaxClassCreateException;
/**
 * TaxClassFactoryInterface
 */
interface TaxClassFactoryInterface
{
    /**
     * Create a new TaxClass.
     *
     * @param int|string $id
     * @param string $key
     * @param string $name
     * @param bool $active
     * @param int $priority
     * @return TaxClassInterface
     * @throws TaxClassCreateException
     */
    public function createTaxClass(
        int|string $id,
        string $key = '',
        string $name = '',
        bool $active = true,
        int $priority = 0,
    ): TaxClassInterface;

    /**
     * Create a new TaxClass from an array such as stored tax classes:
     *
     * ['id' => 1, 'key' => 'normal', 'name' => 'Normal', 'active' => true, 'priority' => 0]
     *
     * 'active' and 'priority' may be numeric strings
     * as returned by the database.
     *
     * @param array<string, mixed> $class
     * @return TaxClassInterface
     * @throws TaxClassCreateException
     */
    public function createTaxClassFromArray(array $class): TaxClassInterface;
}