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

use Tobento\Service\Money\Exception\InvalidArgumentException;
use Tobento\Service\Money\Number\NumberFactory;
use Tobento\Service\Money\Number\NumberInterface;

/**
 * Currency
 */
class Currency implements CurrencyInterface
{
    /**
     * Create a new Currency.
     *
     * @param string $key The key such as 'CHF'.
     * @param string $name
     * @param int $decimals
     * @param null|NumberInterface $roundingNet The rounding step for net amounts, null to round to the decimals only.
     * @param null|NumberInterface $roundingGross The rounding step for gross amounts such as 0.05.
     * @param string $symbol The symbol, the key if empty.
     * @param SymbolPlacement $symbolPlacement
     * @param string $symbolSeparator The text between the symbol and the number, e.g. ' ' or ''.
     * @param string $thousandSeparator
     * @param string $decimalSeparator
     * @throws InvalidArgumentException
     */
    public function __construct(
        protected string $key,
        protected string $name = '',
        protected int $decimals = 2,
        protected null|NumberInterface $roundingNet = null,
        protected null|NumberInterface $roundingGross = null,
        protected string $symbol = '',
        protected SymbolPlacement $symbolPlacement = SymbolPlacement::Before,
        protected string $symbolSeparator = ' ',
        protected string $thousandSeparator = "'",
        protected string $decimalSeparator = '.',
    ) {
        if (trim($key) === '') {
            throw new InvalidArgumentException('Currency key must not be empty');
        }

        if ($decimals < 0) {
            throw new InvalidArgumentException('Currency decimals must be zero or greater');
        }

        foreach ([$roundingNet, $roundingGross] as $step) {
            if ($step !== null && !$step->isPositive()) {
                throw new InvalidArgumentException('Currency rounding step must be greater than zero');
            }
        }
    }

    /**
     * Returns the key such as 'CHF'.
     *
     * @return string
     */
    public function key(): string
    {
        return $this->key;
    }

    /**
     * Returns the name such as 'Schweizer Franken'.
     *
     * @return string
     */
    public function name(): string
    {
        return $this->name;
    }

    /**
     * Returns the number of decimals such as 2.
     *
     * @return int
     */
    public function decimals(): int
    {
        return $this->decimals;
    }

    /**
     * Returns the rounding step for net amounts such as 0.01 or null to round to the decimals only.
     *
     * @return null|NumberInterface
     */
    public function roundingNet(): null|NumberInterface
    {
        return $this->roundingNet;
    }

    /**
     * Returns the rounding step for gross amounts such as 0.05 or null to round to the decimals only.
     *
     * @return null|NumberInterface
     */
    public function roundingGross(): null|NumberInterface
    {
        return $this->roundingGross;
    }

    /**
     * Returns the symbol such as 'CHF', 'Fr.' or '€'.
     *
     * @return string
     */
    public function symbol(): string
    {
        return $this->symbol !== '' ? $this->symbol : $this->key();
    }

    /**
     * Returns the symbol placement.
     *
     * @return SymbolPlacement
     */
    public function symbolPlacement(): SymbolPlacement
    {
        return $this->symbolPlacement;
    }

    /**
     * Returns the text between the symbol and the number, e.g. ' ' for "CHF 1'234.50", '' for "$1,234.50".
     *
     * @return string
     */
    public function symbolSeparator(): string
    {
        return $this->symbolSeparator;
    }

    /**
     * Returns the thousand separator such as "'".
     *
     * @return string
     */
    public function thousandSeparator(): string
    {
        return $this->thousandSeparator;
    }

    /**
     * Returns the decimal separator such as '.'.
     *
     * @return string
     */
    public function decimalSeparator(): string
    {
        return $this->decimalSeparator;
    }

    /**
     * Returns the number in minor units such as cents using the currency decimals.
     *
     * @param NumberInterface $number
     * @return int
     * @throws \OverflowException If the result does not fit into an integer.
     */
    public function toMinorUnits(NumberInterface $number): int
    {
        return $number->toMinorUnits($this->decimals());
    }

    /**
     * Returns the number from minor units such as cents using the currency decimals.
     *
     * @param int $amount
     * @return NumberInterface
     */
    public function fromMinorUnits(int $amount): NumberInterface
    {
        return new NumberFactory()->createNumberFromMinorUnits($amount, $this->decimals());
    }

    /**
     * Returns the object as array.
     *
     * @return array<string, mixed>
     */
    public function toArray(): array
    {
        return [
            'key' => $this->key(),
            'name' => $this->name(),
            'decimals' => $this->decimals(),
            'rounding_net' => $this->roundingNet()?->value(),
            'rounding_gross' => $this->roundingGross()?->value(),
            'symbol' => $this->symbol(),
            'symbol_placement' => $this->symbolPlacement()->value,
            'symbol_separator' => $this->symbolSeparator(),
            'thousand_separator' => $this->thousandSeparator(),
            'decimal_separator' => $this->decimalSeparator(),
        ];
    }

    /**
     * Returns the currency as array for json.
     *
     * @return array<string, mixed>
     */
    public function jsonSerialize(): array
    {
        return $this->toArray();
    }
}