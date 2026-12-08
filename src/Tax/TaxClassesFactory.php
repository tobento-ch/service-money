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
 * TaxClassesFactory
 */
class TaxClassesFactory implements TaxClassesFactoryInterface
{
    /**
     * Create a new TaxClassesFactory.
     *
     * @param TaxClassFactoryInterface $taxClassFactory
     */
    public function __construct(
        protected TaxClassFactoryInterface $taxClassFactory = new TaxClassFactory(),
    ) {}

    /**
     * Create a new TaxClasses.
     *
     * @param TaxClassInterface ...$classes
     * @return TaxClassesInterface
     */
    public function createTaxClasses(TaxClassInterface ...$classes): TaxClassesInterface
    {
        return new TaxClasses(...$classes);
    }

    /**
     * Create a new TaxClasses from an array of tax class arrays. An entry that is not an array throws, with the key and the entry as data.
     *
     * @param array<array-key, mixed> $classes
     * @return TaxClassesInterface
     * @throws TaxClassCreateException
     */
    public function createTaxClassesFromArray(array $classes): TaxClassesInterface
    {
        $created = [];

        foreach ($classes as $key => $class) {
            // not silently skipped, the prices of a missing class would have no tax:
            if (!is_array($class)) {
                throw new TaxClassCreateException(
                    data: [$key => $class],
                    message: sprintf('Invalid tax class at [%s], an array expected', $key),
                );
            }

            $created[] = $this->taxClassFactory->createTaxClassFromArray($class);
        }

        return new TaxClasses(...$created);
    }
}