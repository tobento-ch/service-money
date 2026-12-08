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
 * TaxClassesFactoryInterface
 */
interface TaxClassesFactoryInterface
{
    /**
     * Create a new TaxClasses.
     *
     * @param TaxClassInterface ...$classes
     * @return TaxClassesInterface
     */
    public function createTaxClasses(TaxClassInterface ...$classes): TaxClassesInterface;

    /**
     * Create a new TaxClasses from an array of tax class arrays. An entry that is not an array throws, with the key and the entry as data.
     *
     * @param array<array-key, mixed> $classes
     * @return TaxClassesInterface
     * @throws TaxClassCreateException
     */
    public function createTaxClassesFromArray(array $classes): TaxClassesInterface;
}