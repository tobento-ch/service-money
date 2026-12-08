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

namespace Tobento\Service\Money\Test\Currency;

use JsonSerializable;
use PHPUnit\Framework\TestCase;
use Tobento\Service\Money\Currency\Currency;
use Tobento\Service\Money\Currency\CurrencyInterface;
use Tobento\Service\Money\Currency\SymbolPlacement;
use Tobento\Service\Money\Exception\InvalidArgumentException;
use Tobento\Service\Money\Number\NumberFactory;
use Tobento\Service\Money\Number\NumberInterface;

class CurrencyTest extends TestCase
{
    public function testThatImplementsInterfaces()
    {
        $currency = new Currency(key: 'CHF');

        $this->assertInstanceOf(CurrencyInterface::class, $currency);
        $this->assertInstanceOf(JsonSerializable::class, $currency);
    }

    public function testConstructorWithAllParameters()
    {
        $currency = new Currency(
            key: 'EUR',
            name: 'Euro',
            decimals: 3,
            roundingNet: new NumberFactory()->createNumber(num: '0.01'),
            roundingGross: new NumberFactory()->createNumber(num: '0.05'),
            symbol: '€',
            symbolPlacement: SymbolPlacement::After,
            symbolSeparator: '',
            thousandSeparator: '.',
            decimalSeparator: ',',
        );

        $this->assertSame('EUR', $currency->key());
        $this->assertSame('Euro', $currency->name());
        $this->assertSame(3, $currency->decimals());
        $this->assertSame('0.01', $currency->roundingNet()?->value());
        $this->assertSame('0.05', $currency->roundingGross()?->value());
        $this->assertSame('€', $currency->symbol());
        $this->assertSame(SymbolPlacement::After, $currency->symbolPlacement());
        $this->assertSame('', $currency->symbolSeparator());
        $this->assertSame('.', $currency->thousandSeparator());
        $this->assertSame(',', $currency->decimalSeparator());
    }

    public function testDefaultValues()
    {
        $currency = new Currency(key: 'CHF');

        $this->assertSame('CHF', $currency->key());
        $this->assertSame('', $currency->name());
        $this->assertSame(2, $currency->decimals());
        $this->assertNull($currency->roundingNet());
        $this->assertNull($currency->roundingGross());
        $this->assertSame('CHF', $currency->symbol());
        $this->assertSame(SymbolPlacement::Before, $currency->symbolPlacement());
        $this->assertSame(' ', $currency->symbolSeparator());
        $this->assertSame("'", $currency->thousandSeparator());
        $this->assertSame('.', $currency->decimalSeparator());
    }

    public function testConstructorAcceptsZeroDecimals()
    {
        $this->assertSame(0, new Currency(key: 'JPY', decimals: 0)->decimals());
    }

    public function testConstructorThrowsInvalidArgumentExceptionIfKeyIsEmpty()
    {
        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('Currency key must not be empty');

        new Currency(key: '');
    }

    public function testConstructorThrowsInvalidArgumentExceptionIfKeyIsWhitespaceOnly()
    {
        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('Currency key must not be empty');

        new Currency(key: '  ');
    }

    public function testConstructorThrowsInvalidArgumentExceptionIfDecimalsAreNegative()
    {
        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('Currency decimals must be zero or greater');

        new Currency(key: 'CHF', decimals: -1);
    }

    public function testConstructorThrowsInvalidArgumentExceptionIfRoundingNetIsZero()
    {
        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('Currency rounding step must be greater than zero');

        new Currency(key: 'CHF', roundingNet: new NumberFactory()->createNumber(num: '0'));
    }

    public function testConstructorThrowsInvalidArgumentExceptionIfRoundingGrossIsNegative()
    {
        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('Currency rounding step must be greater than zero');

        new Currency(key: 'CHF', roundingGross: new NumberFactory()->createNumber(num: '-0.05'));
    }

    public function testRoundingNetMethodReturnsSameNumber()
    {
        $roundingNet = new NumberFactory()->createNumber(num: '0.01');

        $currency = new Currency(key: 'CHF', roundingNet: $roundingNet);

        $this->assertInstanceOf(NumberInterface::class, $currency->roundingNet());
        $this->assertSame($roundingNet, $currency->roundingNet());
    }

    public function testRoundingGrossMethodReturnsSameNumber()
    {
        $roundingGross = new NumberFactory()->createNumber(num: '0.05');

        $currency = new Currency(key: 'CHF', roundingGross: $roundingGross);

        $this->assertInstanceOf(NumberInterface::class, $currency->roundingGross());
        $this->assertSame($roundingGross, $currency->roundingGross());
    }

    public function testSymbolMethodReturnsKeyIfNoSymbol()
    {
        $this->assertSame('CHF', new Currency(key: 'CHF')->symbol());
        $this->assertSame('CHF', new Currency(key: 'CHF', symbol: '')->symbol());
        $this->assertSame('Fr.', new Currency(key: 'CHF', symbol: 'Fr.')->symbol());
    }

    public function testToMinorUnitsMethod()
    {
        $numberFactory = new NumberFactory();

        $this->assertSame(1234, new Currency(key: 'CHF')->toMinorUnits(number: $numberFactory->createNumber(num: '12.34')));
        $this->assertSame(-1234, new Currency(key: 'CHF')->toMinorUnits(number: $numberFactory->createNumber(num: '-12.34')));
        $this->assertSame(0, new Currency(key: 'CHF')->toMinorUnits(number: $numberFactory->createNumber(num: '0')));
    }

    public function testToMinorUnitsMethodRoundsHalfAwayFromZero()
    {
        $numberFactory = new NumberFactory();
        $currency = new Currency(key: 'CHF');

        $this->assertSame(1235, $currency->toMinorUnits(number: $numberFactory->createNumber(num: '12.345')));
        $this->assertSame(1234, $currency->toMinorUnits(number: $numberFactory->createNumber(num: '12.344')));
        $this->assertSame(-1235, $currency->toMinorUnits(number: $numberFactory->createNumber(num: '-12.345')));
    }

    public function testToMinorUnitsMethodUsesDecimals()
    {
        $number = new NumberFactory()->createNumber(num: '12.345');

        $this->assertSame(12, new Currency(key: 'JPY', decimals: 0)->toMinorUnits(number: $number));
        $this->assertSame(12345, new Currency(key: 'BHD', decimals: 3)->toMinorUnits(number: $number));
    }

    public function testFromMinorUnitsMethod()
    {
        $currency = new Currency(key: 'CHF');

        $this->assertInstanceOf(NumberInterface::class, $currency->fromMinorUnits(amount: 1234));
        $this->assertSame('12.34', $currency->fromMinorUnits(amount: 1234)->value());
        $this->assertSame('-0.05', $currency->fromMinorUnits(amount: -5)->value());
    }

    public function testFromMinorUnitsMethodUsesDecimals()
    {
        $this->assertSame('1234', new Currency(key: 'JPY', decimals: 0)->fromMinorUnits(amount: 1234)->value());
        $this->assertSame('1.234', new Currency(key: 'BHD', decimals: 3)->fromMinorUnits(amount: 1234)->value());
    }

    public function testToMinorUnitsAndFromMinorUnitsMethodsAreReversible()
    {
        $currency = new Currency(key: 'CHF');

        $number = $currency->fromMinorUnits(amount: $currency->toMinorUnits(number: new NumberFactory()->createNumber(num: '49.90')));

        $this->assertSame('49.90', $number->value());
    }

    public function testToArrayMethod()
    {
        $currency = new Currency(
            key: 'EUR',
            name: 'Euro',
            decimals: 2,
            roundingGross: new NumberFactory()->createNumber(num: '0.05'),
            symbol: '€',
            symbolPlacement: SymbolPlacement::After,
            symbolSeparator: '',
            thousandSeparator: '.',
            decimalSeparator: ',',
        );

        $this->assertSame(
            [
                'key' => 'EUR',
                'name' => 'Euro',
                'decimals' => 2,
                'rounding_net' => null,
                'rounding_gross' => '0.05',
                'symbol' => '€',
                'symbol_placement' => 1,
                'symbol_separator' => '',
                'thousand_separator' => '.',
                'decimal_separator' => ',',
            ],
            $currency->toArray()
        );
    }

    public function testToArrayMethodContainsKeyAsSymbolIfNoSymbol()
    {
        $this->assertSame('CHF', new Currency(key: 'CHF')->toArray()['symbol']);
    }

    public function testJsonSerializeMethod()
    {
        $currency = new Currency(key: 'EUR', name: 'Euro', symbol: '€');

        $this->assertSame($currency->toArray(), $currency->jsonSerialize());
        $this->assertSame(json_encode($currency->toArray()), json_encode($currency));
    }
}