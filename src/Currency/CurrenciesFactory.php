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

namespace Tobento\Service\Money\Currency;

use Tobento\Service\Money\Exception\CurrencyCreateException;

/**
 * CurrenciesFactory
 */
class CurrenciesFactory implements CurrenciesFactoryInterface
{
    /**
     * Create a new CurrenciesFactory.
     *
     * @param CurrencyFactoryInterface $currencyFactory
     */
    public function __construct(
        protected CurrencyFactoryInterface $currencyFactory = new CurrencyFactory(),
    ) {}

    /**
     * Create a new Currencies.
     *
     * @param CurrencyInterface ...$currencies
     * @return CurrenciesInterface
     */
    public function createCurrencies(CurrencyInterface ...$currencies): CurrenciesInterface
    {
        return new Currencies(...$currencies);
    }

    /**
     * Create a new Currencies from an array of currency arrays.
     * A currency with 'default' => true (or 1, '1') is the default, otherwise the first.
     *
     * @param array<array-key, array<string, mixed>> $currencies
     * @return CurrenciesInterface
     * @throws CurrencyCreateException
     */
    public function createCurrenciesFromArray(array $currencies): CurrenciesInterface
    {
        $created = [];
        $defaultKey = null;

        foreach ($currencies as $currency) {
            if (!is_array($currency)) {
                continue;
            }

            $isDefault = $this->isDefault($currency);
            unset($currency['default']);

            $created[] = $new = $this->currencyFactory->createCurrencyFromArray($currency);

            if ($isDefault && $defaultKey === null) {
                $defaultKey = $new->key();
            }
        }

        $created = new Currencies(...$created);

        return $defaultKey === null ? $created : $created->withDefault($defaultKey);
    }

    /**
     * Returns true if the default value of the currency is true, accepting bool, 0/1 and '0'/'1' as of stored data.
     *
     * @param array<array-key, mixed> $currency
     * @return bool
     */
    protected function isDefault(array $currency): bool
    {
        $value = $currency['default'] ?? null;

        return match (true) {
            $value === null => false,
            is_bool($value) => $value,
            $value === 1, $value === '1' => true,
            $value === 0, $value === '0' => false,
            default => throw new CurrencyCreateException(data: $currency, message: 'Invalid boolean value for [default]'),
        };
    }
}