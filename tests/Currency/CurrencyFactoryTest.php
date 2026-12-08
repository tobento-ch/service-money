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

use PHPUnit\Framework\TestCase;
use Stringable;
use Tobento\Service\Money\Currency\CurrencyFactory;
use Tobento\Service\Money\Currency\CurrencyFactoryInterface;
use Tobento\Service\Money\Currency\CurrencyInterface;
use Tobento\Service\Money\Currency\SymbolPlacement;
use Tobento\Service\Money\Exception\CurrencyCreateException;
use Tobento\Service\Money\Exception\InvalidArgumentException;
use Tobento\Service\Money\Number\NumberFactory;
use Tobento\Service\Money\Number\NumberInterface;

class CurrencyFactoryTest extends TestCase
{
    public function testThatImplementsInterfaces()
    {
        $this->assertInstanceOf(CurrencyFactoryInterface::class, new CurrencyFactory());
    }

    public function testConstructorWithNumberFactory()
    {
        // an own number factory, used for the rounding steps:
        $numberFactory = new class () extends NumberFactory {
            public array $created = [];

            public function createNumber(NumberInterface|Stringable|string|int|float $num): NumberInterface
            {
                $this->created[] = $num;
                return parent::createNumber($num);
            }
        };

        new CurrencyFactory(numberFactory: $numberFactory)->createCurrency(key: 'CHF', roundingGross: '0.05');

        $this->assertSame(['0.05'], $numberFactory->created);
    }

    public function testCreateCurrencyMethod()
    {
        $currency = new CurrencyFactory()->createCurrency(key: 'CHF');

        $this->assertInstanceOf(CurrencyInterface::class, $currency);
        $this->assertSame('CHF', $currency->key());
    }

    public function testCreateCurrencyMethodWithAllParameters()
    {
        $currency = new CurrencyFactory()->createCurrency(
            key: 'EUR',
            name: 'Euro',
            decimals: 3,
            roundingNet: '0.01',
            roundingGross: '0.05',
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

    public function testCreateCurrencyMethodWithRoundingNumber()
    {
        $roundingGross = new NumberFactory()->createNumber(num: '0.05');

        $currency = new CurrencyFactory()->createCurrency(key: 'CHF', roundingGross: $roundingGross);

        $this->assertSame('0.05', $currency->roundingGross()?->value());
    }

    public function testCreateCurrencyMethodTreatsZeroAndEmptyRoundingAsNone()
    {
        $currencyFactory = new CurrencyFactory();

        $this->assertNull($currencyFactory->createCurrency(key: 'CHF', roundingGross: '0')->roundingGross());
        $this->assertNull($currencyFactory->createCurrency(key: 'CHF', roundingGross: '0.00')->roundingGross());
        $this->assertNull($currencyFactory->createCurrency(key: 'CHF', roundingGross: '')->roundingGross());
        $this->assertNull($currencyFactory->createCurrency(key: 'CHF', roundingNet: null)->roundingNet());
    }

    public function testCreateCurrencyMethodThrowsCurrencyCreateExceptionIfKeyIsEmpty()
    {
        $this->expectException(CurrencyCreateException::class);
        $this->expectExceptionMessage('Currency key must not be empty');

        new CurrencyFactory()->createCurrency(key: '');
    }

    public function testCreateCurrencyMethodThrowsCurrencyCreateExceptionIfDecimalsAreNegative()
    {
        $this->expectException(CurrencyCreateException::class);
        $this->expectExceptionMessage('Currency decimals must be zero or greater');

        new CurrencyFactory()->createCurrency(key: 'CHF', decimals: -1);
    }

    public function testCreateCurrencyMethodThrowsCurrencyCreateExceptionIfRoundingIsNegative()
    {
        $this->expectException(CurrencyCreateException::class);
        $this->expectExceptionMessage('Currency rounding step must be greater than zero');

        new CurrencyFactory()->createCurrency(key: 'CHF', roundingGross: '-0.05');
    }

    public function testCreateCurrencyMethodThrowsCurrencyCreateExceptionIfRoundingIsInvalid()
    {
        $this->expectException(CurrencyCreateException::class);
        $this->expectExceptionMessage('Invalid number [abc]');

        new CurrencyFactory()->createCurrency(key: 'CHF', roundingGross: 'abc');
    }

    public function testCreateCurrencyMethodThrowsCurrencyCreateExceptionWithPrevious()
    {
        try {
            new CurrencyFactory()->createCurrency(key: '');
        } catch (CurrencyCreateException $e) {
            $this->assertInstanceOf(InvalidArgumentException::class, $e->getPrevious());
            return;
        }

        $this->fail('CurrencyCreateException was not thrown');
    }

    public function testCreateCurrencyFromArrayMethod()
    {
        $currency = new CurrencyFactory()->createCurrencyFromArray(currency: [
            'key' => 'EUR',
            'name' => 'Euro',
            'decimals' => 3,
            'rounding_net' => '0.01',
            'rounding_gross' => '0.05',
            'symbol' => '€',
            'symbol_placement' => 1,
            'symbol_separator' => '',
            'thousand_separator' => '.',
            'decimal_separator' => ',',
        ]);

        $this->assertInstanceOf(CurrencyInterface::class, $currency);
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

    public function testCreateCurrencyFromArrayMethodWithDefaultValues()
    {
        $currency = new CurrencyFactory()->createCurrencyFromArray(currency: ['key' => 'CHF']);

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

    public function testCreateCurrencyFromArrayMethodWithToArrayOfCurrency()
    {
        $currency = new CurrencyFactory()->createCurrency(
            key: 'EUR',
            name: 'Euro',
            roundingGross: '0.05',
            symbol: '€',
            symbolPlacement: SymbolPlacement::After,
            thousandSeparator: '.',
            decimalSeparator: ',',
        );

        $createdCurrency = new CurrencyFactory()->createCurrencyFromArray(currency: $currency->toArray());

        $this->assertSame($currency->toArray(), $createdCurrency->toArray());
    }

    public function testCreateCurrencyFromArrayMethodAcceptsStoredValues()
    {
        // as of stored data, e.g. strings of a database:
        $currency = new CurrencyFactory()->createCurrencyFromArray(currency: [
            'key' => 'CHF',
            'decimals' => '3',
            'rounding_gross' => 0.05,
            'symbol_placement' => '1',
        ]);

        $this->assertSame(3, $currency->decimals());
        $this->assertSame('0.05', $currency->roundingGross()?->value());
        $this->assertSame(SymbolPlacement::After, $currency->symbolPlacement());
    }

    public function testCreateCurrencyFromArrayMethodAcceptsSymbolPlacementEnum()
    {
        $currency = new CurrencyFactory()->createCurrencyFromArray(currency: [
            'key' => 'CHF',
            'symbol_placement' => SymbolPlacement::After,
        ]);

        $this->assertSame(SymbolPlacement::After, $currency->symbolPlacement());
    }

    public function testCreateCurrencyFromArrayMethodTreatsEmptyValuesAsDefault()
    {
        $currency = new CurrencyFactory()->createCurrencyFromArray(currency: [
            'key' => 'CHF',
            'decimals' => '',
            'rounding_gross' => '',
            'symbol_placement' => '',
        ]);

        $this->assertSame(2, $currency->decimals());
        $this->assertNull($currency->roundingGross());
        $this->assertSame(SymbolPlacement::Before, $currency->symbolPlacement());
    }

    public function testCreateCurrencyFromArrayMethodThrowsCurrencyCreateExceptionIfKeyIsMissing()
    {
        $this->expectException(CurrencyCreateException::class);
        $this->expectExceptionMessage('Currency key must not be empty');

        new CurrencyFactory()->createCurrencyFromArray(currency: ['name' => 'Euro']);
    }

    public function testCreateCurrencyFromArrayMethodThrowsCurrencyCreateExceptionIfDecimalsAreInvalid()
    {
        $this->expectException(CurrencyCreateException::class);
        $this->expectExceptionMessage('Invalid integer value for [decimals]');

        new CurrencyFactory()->createCurrencyFromArray(currency: ['key' => 'CHF', 'decimals' => '2.5']);
    }

    public function testCreateCurrencyFromArrayMethodThrowsCurrencyCreateExceptionIfDecimalsAreFloat()
    {
        $this->expectException(CurrencyCreateException::class);
        $this->expectExceptionMessage('Invalid integer value for [decimals]');

        new CurrencyFactory()->createCurrencyFromArray(currency: ['key' => 'CHF', 'decimals' => 2.0]);
    }

    public function testCreateCurrencyFromArrayMethodThrowsCurrencyCreateExceptionIfRoundingIsInvalid()
    {
        $this->expectException(CurrencyCreateException::class);
        $this->expectExceptionMessage('Invalid number [array]');

        new CurrencyFactory()->createCurrencyFromArray(currency: ['key' => 'CHF', 'rounding_gross' => ['0.05']]);
    }

    public function testCreateCurrencyFromArrayMethodThrowsCurrencyCreateExceptionIfSymbolPlacementIsUnknown()
    {
        $this->expectException(CurrencyCreateException::class);
        $this->expectExceptionMessage('Invalid value for [symbol_placement]');

        new CurrencyFactory()->createCurrencyFromArray(currency: ['key' => 'CHF', 'symbol_placement' => 5]);
    }

    public function testCreateCurrencyFromArrayMethodThrowsCurrencyCreateExceptionIfSymbolPlacementIsName()
    {
        $this->expectException(CurrencyCreateException::class);
        $this->expectExceptionMessage('Invalid integer value for [symbol_placement]');

        new CurrencyFactory()->createCurrencyFromArray(currency: ['key' => 'CHF', 'symbol_placement' => 'after']);
    }

    public function testCreateCurrencyFromArrayMethodThrowsCurrencyCreateExceptionWithData()
    {
        $currency = ['key' => 'BHD', 'decimals' => '2.5'];

        try {
            new CurrencyFactory()->createCurrencyFromArray(currency: $currency);
        } catch (CurrencyCreateException $e) {
            // the given data, e.g. to log which stored currency is invalid:
            $this->assertSame($currency, $e->data());
            $this->assertSame('Invalid integer value for [decimals]', $e->getMessage());
            return;
        }

        $this->fail('CurrencyCreateException was not thrown');
    }

    public function testCreateCurrencyFromArrayMethodThrowsCurrencyCreateExceptionWithDataIfCreateCurrencyFails()
    {
        $currency = ['key' => 'CHF', 'decimals' => -1];

        try {
            new CurrencyFactory()->createCurrencyFromArray(currency: $currency);
        } catch (CurrencyCreateException $e) {
            // the given array, not the parameters of createCurrency():
            $this->assertSame($currency, $e->data());
            $this->assertSame('Currency decimals must be zero or greater', $e->getMessage());
            $this->assertInstanceOf(CurrencyCreateException::class, $e->getPrevious());
            return;
        }

        $this->fail('CurrencyCreateException was not thrown');
    }

    public function testCreateCurrencyMethodThrowsCurrencyCreateExceptionWithoutData()
    {
        try {
            new CurrencyFactory()->createCurrency(key: '');
        } catch (CurrencyCreateException $e) {
            $this->assertSame([], $e->data());
            return;
        }

        $this->fail('CurrencyCreateException was not thrown');
    }
}