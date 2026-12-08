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
use Tobento\Service\Money\Exception\InvalidArgumentException;
use Tobento\Service\Money\Exception\InvalidNumberException;
use Tobento\Service\Money\Number\NumberFactory;
use Tobento\Service\Money\Number\NumberFactoryInterface;
use Tobento\Service\Money\Number\NumberInterface;

/**
 * CurrencyFactory
 */
class CurrencyFactory implements CurrencyFactoryInterface
{
    /**
     * Create a new CurrencyFactory.
     *
     * @param NumberFactoryInterface $numberFactory
     */
    public function __construct(
        protected NumberFactoryInterface $numberFactory = new NumberFactory(),
    ) {}

    /**
     * Create a new Currency.
     *
     * @param string $key The key such as 'CHF'.
     * @param string $name
     * @param int $decimals
     * @param null|NumberInterface|string $roundingNet The rounding step for net amounts, null or zero for none.
     * @param null|NumberInterface|string $roundingGross The rounding step for gross amounts, null or zero for none.
     * @param string $symbol
     * @param SymbolPlacement $symbolPlacement
     * @param string $symbolSeparator The text between the symbol and the number.
     * @param string $thousandSeparator
     * @param string $decimalSeparator
     * @return CurrencyInterface
     * @throws CurrencyCreateException
     */
    public function createCurrency(
        string $key,
        string $name = '',
        int $decimals = 2,
        null|NumberInterface|string $roundingNet = null,
        null|NumberInterface|string $roundingGross = null,
        string $symbol = '',
        SymbolPlacement $symbolPlacement = SymbolPlacement::Before,
        string $symbolSeparator = ' ',
        string $thousandSeparator = "'",
        string $decimalSeparator = '.',
    ): CurrencyInterface {
        try {
            return new Currency(
                key: $key,
                name: $name,
                decimals: $decimals,
                roundingNet: $this->toStep($roundingNet),
                roundingGross: $this->toStep($roundingGross),
                symbol: $symbol,
                symbolPlacement: $symbolPlacement,
                symbolSeparator: $symbolSeparator,
                thousandSeparator: $thousandSeparator,
                decimalSeparator: $decimalSeparator,
            );
        } catch (CurrencyCreateException $e) {
            throw $e;
        } catch (InvalidArgumentException $e) {
            throw new CurrencyCreateException(message: $e->getMessage(), previous: $e);
        }
    }

    /**
     * Create a new Currency from an array such as stored currencies.
     *
     * @param array<string, mixed> $currency
     * @return CurrencyInterface
     * @throws CurrencyCreateException
     */
    public function createCurrencyFromArray(array $currency): CurrencyInterface
    {
        try {
            return $this->createCurrency(
                key: $this->string($currency, ['key'], ''),
                name: $this->string($currency, ['name'], ''),
                decimals: $this->int($currency, 'decimals', 2),
                roundingNet: $this->arrayStep($currency, 'rounding_net'),
                roundingGross: $this->arrayStep($currency, 'rounding_gross'),
                symbol: $this->string($currency, ['symbol'], ''),
                symbolPlacement: $this->symbolPlacement($currency),
                symbolSeparator: $this->string($currency, ['symbol_separator'], ' '),
                thousandSeparator: $this->string($currency, ['thousand_separator'], "'"),
                decimalSeparator: $this->string($currency, ['decimal_separator'], '.'),
            );
        } catch (InvalidArgumentException $e) {
            // with the given data, e.g. to log which stored data is invalid:
            throw new CurrencyCreateException(data: $currency, message: $e->getMessage(), previous: $e);
        }
    }

    /**
     * Returns the first string value of the keys or the default.
     *
     * @param array<string, mixed> $array
     * @param array<int, string> $keys
     * @param string $default
     * @return string
     */
    protected function string(array $array, array $keys, string $default): string
    {
        foreach ($keys as $key) {
            if (isset($array[$key]) && is_string($array[$key])) {
                return $array[$key];
            }
        }

        return $default;
    }

    /**
     * Returns the value as int, accepting int and integer strings.
     *
     * @param array<string, mixed> $array
     * @param string $key
     * @param int $default
     * @return int
     */
    protected function int(array $array, string $key, int $default): int
    {
        $value = $array[$key] ?? null;

        if ($value === null || $value === '') {
            return $default;
        }

        if (is_int($value)) {
            return $value;
        }

        if (is_string($value) && preg_match('/^[+-]?\d+$/', $value)) {
            return intval($value);
        }

        throw new InvalidArgumentException(sprintf('Invalid integer value for [%s]', $key));
    }

    /**
     * Returns the symbol placement: a SymbolPlacement, 0/1 or '0'/'1' (e.g. as stored in a database), default before.
     *
     * @param array<string, mixed> $array
     * @return SymbolPlacement
     */
    protected function symbolPlacement(array $array): SymbolPlacement
    {
        $value = $array['symbol_placement'] ?? null;

        if ($value instanceof SymbolPlacement) {
            return $value;
        }

        if ($value === null || $value === '') {
            return SymbolPlacement::Before;
        }

        $placement = SymbolPlacement::tryFrom($this->int($array, 'symbol_placement', 0));

        if ($placement === null) {
            throw new InvalidArgumentException('Invalid value for [symbol_placement]');
        }

        return $placement;
    }

    /**
     * Returns the rounding step or null if none or zero.
     *
     * @param null|NumberInterface|string $step
     * @return null|NumberInterface
     */
    protected function toStep(null|NumberInterface|string $step): null|NumberInterface
    {
        if ($step === null || $step === '') {
            return null;
        }

        $step = $this->numberFactory->createNumber($step);

        return $step->isZero() ? null : $step;
    }

    /**
     * Returns the rounding step value from the array.
     *
     * @param array<string, mixed> $array
     * @param string $key
     * @return null|NumberInterface|string
     */
    protected function arrayStep(array $array, string $key): null|NumberInterface|string
    {
        $value = $array[$key] ?? null;

        if ($value === null || $value instanceof NumberInterface || is_string($value)) {
            return $value;
        }

        if (is_int($value) || is_float($value)) {
            return $this->numberFactory->createNumber($value);
        }

        throw new InvalidNumberException($value);
    }
}