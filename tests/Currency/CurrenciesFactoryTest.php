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
use Tobento\Service\Money\Currency\Currencies;
use Tobento\Service\Money\Currency\CurrenciesFactory;
use Tobento\Service\Money\Currency\CurrenciesFactoryInterface;
use Tobento\Service\Money\Currency\CurrenciesInterface;
use Tobento\Service\Money\Currency\CurrencyFactory;
use Tobento\Service\Money\Currency\CurrencyInterface;
use Tobento\Service\Money\Exception\CurrencyCreateException;
use Tobento\Service\Money\Exception\InvalidArgumentException;

class CurrenciesFactoryTest extends TestCase
{
    public function testThatImplementsInterfaces()
    {
        $this->assertInstanceOf(CurrenciesFactoryInterface::class, new CurrenciesFactory());
    }

    public function testConstructorWithCurrencyFactory()
    {
        // an own currency factory, used for each currency:
        $currencyFactory = new class () extends CurrencyFactory {
            public function createCurrencyFromArray(array $currency): CurrencyInterface
            {
                return parent::createCurrencyFromArray([...$currency, 'name' => 'Custom']);
            }
        };

        $currencies = new CurrenciesFactory(currencyFactory: $currencyFactory)
            ->createCurrenciesFromArray(currencies: [['key' => 'CHF', 'name' => 'Swiss Franc']]);

        $this->assertSame('Custom', $currencies->get(key: 'CHF')?->name());
    }

    public function testCreateCurrenciesMethod()
    {
        $chf = new CurrencyFactory()->createCurrency(key: 'CHF');
        $eur = new CurrencyFactory()->createCurrency(key: 'EUR');

        $currencies = new CurrenciesFactory()->createCurrencies($chf, $eur);

        $this->assertInstanceOf(CurrenciesInterface::class, $currencies);
        $this->assertSame(['CHF' => $chf, 'EUR' => $eur], $currencies->all());
        $this->assertSame('CHF', $currencies->default()->key());
    }

    public function testCreateCurrenciesMethodWithoutCurrencies()
    {
        $currencies = new CurrenciesFactory()->createCurrencies();

        $this->assertSame([], $currencies->all());
    }

    public function testCreateCurrenciesFromArrayMethod()
    {
        $currencies = new CurrenciesFactory()->createCurrenciesFromArray(currencies: [
            ['key' => 'CHF', 'name' => 'Swiss Franc'],
            ['key' => 'JPY', 'name' => 'Yen', 'decimals' => 0, 'symbol' => '¥'],
        ]);

        $this->assertInstanceOf(CurrenciesInterface::class, $currencies);
        $this->assertSame(['CHF', 'JPY'], array_keys($currencies->all()));
        $this->assertSame('Swiss Franc', $currencies->get(key: 'CHF')?->name());
        $this->assertSame(0, $currencies->get(key: 'JPY')?->decimals());
        $this->assertSame('¥', $currencies->get(key: 'JPY')?->symbol());
    }

    public function testCreateCurrenciesFromArrayMethodWithoutCurrencies()
    {
        $currencies = new CurrenciesFactory()->createCurrenciesFromArray(currencies: []);

        $this->assertSame([], $currencies->all());
    }

    public function testCreateCurrenciesFromArrayMethodUsesDefault()
    {
        $currencies = new CurrenciesFactory()->createCurrenciesFromArray(currencies: [
            ['key' => 'CHF'],
            ['key' => 'EUR', 'default' => true],
        ]);

        $this->assertSame('EUR', $currencies->default()->key());
    }

    public function testCreateCurrenciesFromArrayMethodUsesFirstIfNoDefault()
    {
        $currencies = new CurrenciesFactory()->createCurrenciesFromArray(currencies: [
            ['key' => 'CHF', 'default' => false],
            ['key' => 'EUR'],
        ]);

        $this->assertSame('CHF', $currencies->default()->key());
    }

    public function testCreateCurrenciesFromArrayMethodUsesFirstDefaultIfSeveral()
    {
        $currencies = new CurrenciesFactory()->createCurrenciesFromArray(currencies: [
            ['key' => 'CHF'],
            ['key' => 'EUR', 'default' => true],
            ['key' => 'USD', 'default' => true],
        ]);

        $this->assertSame('EUR', $currencies->default()->key());
    }

    public function testCreateCurrenciesFromArrayMethodAcceptsOneAsDefault()
    {
        $currencies = new CurrenciesFactory()->createCurrenciesFromArray(currencies: [
            ['key' => 'CHF', 'default' => 0],
            ['key' => 'EUR', 'default' => 1],
        ]);

        $this->assertSame('EUR', $currencies->default()->key());

        // as of stored data:
        $currencies = new CurrenciesFactory()->createCurrenciesFromArray(currencies: [
            ['key' => 'CHF', 'default' => '0'],
            ['key' => 'EUR', 'default' => '1'],
        ]);

        $this->assertSame('EUR', $currencies->default()->key());
    }

    public function testCreateCurrenciesFromArrayMethodSkipsNonArrays()
    {
        $currencies = new CurrenciesFactory()->createCurrenciesFromArray(currencies: [
            'CHF',
            null,
            ['key' => 'EUR'],
        ]);

        $this->assertSame(['EUR'], array_keys($currencies->all()));
    }

    public function testCreateCurrenciesFromArrayMethodReplacesCurrencyOfSameKey()
    {
        $currencies = new CurrenciesFactory()->createCurrenciesFromArray(currencies: [
            ['key' => 'CHF', 'name' => 'Franc'],
            ['key' => 'CHF', 'name' => 'Swiss Franc'],
        ]);

        $this->assertCount(1, $currencies);
        $this->assertSame('Swiss Franc', $currencies->get(key: 'CHF')?->name());
    }

    public function testCreateCurrenciesFromArrayMethodWithToArrayOfCurrencies()
    {
        $currencies = new Currencies(
            new CurrencyFactory()->createCurrency(key: 'CHF', name: 'Swiss Franc', roundingGross: '0.05'),
            new CurrencyFactory()->createCurrency(key: 'EUR', name: 'Euro', symbol: '€'),
        )->withDefault(key: 'EUR');

        $createdCurrencies = new CurrenciesFactory()->createCurrenciesFromArray(currencies: $currencies->toArray());

        $this->assertSame($currencies->toArray(), $createdCurrencies->toArray());
        $this->assertSame('EUR', $createdCurrencies->default()->key());
    }

    public function testCreateCurrenciesFromArrayMethodThrowsCurrencyCreateExceptionIfCurrencyIsInvalid()
    {
        $this->expectException(CurrencyCreateException::class);
        $this->expectExceptionMessage('Currency key must not be empty');

        new CurrenciesFactory()->createCurrenciesFromArray(currencies: [
            ['key' => 'CHF'],
            ['name' => 'Euro'],
        ]);
    }

    public function testCreateCurrenciesFromArrayMethodThrowsCurrencyCreateExceptionIfDefaultIsInvalid()
    {
        $this->expectException(CurrencyCreateException::class);
        $this->expectExceptionMessage('Invalid boolean value for [default]');

        new CurrenciesFactory()->createCurrenciesFromArray(currencies: [
            ['key' => 'CHF', 'default' => 'true'],
        ]);
    }

    public function testCreateCurrenciesFromArrayMethodThrowsCurrencyCreateExceptionWithPrevious()
    {
        try {
            new CurrenciesFactory()->createCurrenciesFromArray(currencies: [['key' => 'CHF', 'decimals' => -1]]);
        } catch (CurrencyCreateException $e) {
            $this->assertSame('Currency decimals must be zero or greater', $e->getMessage());
            $this->assertInstanceOf(InvalidArgumentException::class, $e->getPrevious());
            return;
        }

        $this->fail('CurrencyCreateException was not thrown');
    }

    public function testCreateCurrenciesFromArrayMethodThrowsCurrencyCreateExceptionWithDataOfInvalidCurrency()
    {
        try {
            new CurrenciesFactory()->createCurrenciesFromArray(currencies: [
                ['key' => 'CHF'],
                ['key' => 'BHD', 'decimals' => '2.5'],
                ['key' => 'EUR'],
            ]);
        } catch (CurrencyCreateException $e) {
            // the invalid currency, not all currencies:
            $this->assertSame(['key' => 'BHD', 'decimals' => '2.5'], $e->data());
            return;
        }

        $this->fail('CurrencyCreateException was not thrown');
    }

    public function testCreateCurrenciesFromArrayMethodThrowsCurrencyCreateExceptionWithDataIfDefaultIsInvalid()
    {
        try {
            new CurrenciesFactory()->createCurrenciesFromArray(currencies: [
                ['key' => 'CHF'],
                ['key' => 'EUR', 'default' => 'yes'],
            ]);
        } catch (CurrencyCreateException $e) {
            $this->assertSame(['key' => 'EUR', 'default' => 'yes'], $e->data());
            return;
        }

        $this->fail('CurrencyCreateException was not thrown');
    }
}