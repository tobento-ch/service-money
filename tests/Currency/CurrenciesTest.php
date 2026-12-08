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

use Countable;
use IteratorAggregate;
use JsonSerializable;
use PHPUnit\Framework\TestCase;
use Tobento\Service\Money\Currency\Currencies;
use Tobento\Service\Money\Currency\CurrenciesInterface;
use Tobento\Service\Money\Currency\CurrencyFactory;
use Tobento\Service\Money\Currency\CurrencyInterface;
use Tobento\Service\Money\Exception\InvalidArgumentException;
use Tobento\Service\Money\Exception\LogicException;

class CurrenciesTest extends TestCase
{
    public function testThatImplementsInterfaces()
    {
        $currencies = new Currencies();

        $this->assertInstanceOf(CurrenciesInterface::class, $currencies);
        $this->assertInstanceOf(Countable::class, $currencies);
        $this->assertInstanceOf(IteratorAggregate::class, $currencies);
        $this->assertInstanceOf(JsonSerializable::class, $currencies);
    }

    public function testConstructorWithoutCurrencies()
    {
        $currencies = new Currencies();

        $this->assertSame([], $currencies->all());
        $this->assertSame(0, $currencies->count());
    }

    public function testConstructorKeysCurrenciesByKey()
    {
        $chf = $this->createCurrency(key: 'CHF');
        $eur = $this->createCurrency(key: 'EUR');

        $currencies = new Currencies($chf, $eur);

        $this->assertSame(['CHF' => $chf, 'EUR' => $eur], $currencies->all());
    }

    public function testConstructorReplacesCurrencyOfSameKey()
    {
        $chf = $this->createCurrency(key: 'CHF', name: 'Franc');
        $otherChf = $this->createCurrency(key: 'CHF', name: 'Swiss Franc');

        $currencies = new Currencies($chf, $otherChf);

        $this->assertSame(['CHF' => $otherChf], $currencies->all());
    }

    public function testWithCurrenciesMethodReplacesAllCurrencies()
    {
        $chf = $this->createCurrency(key: 'CHF');
        $eur = $this->createCurrency(key: 'EUR');
        $usd = $this->createCurrency(key: 'USD');

        $currencies = new Currencies($chf);
        $newCurrencies = $currencies->withCurrencies($eur, $usd);

        $this->assertNotSame($currencies, $newCurrencies);
        $this->assertSame(['CHF' => $chf], $currencies->all());
        $this->assertSame(['EUR' => $eur, 'USD' => $usd], $newCurrencies->all());
    }

    public function testWithCurrenciesMethodKeepsDefaultIfItStillExists()
    {
        $currencies = new Currencies($this->createCurrency(key: 'CHF'), $this->createCurrency(key: 'EUR'))
            ->withDefault(key: 'EUR')
            ->withCurrencies($this->createCurrency(key: 'CHF'), $this->createCurrency(key: 'EUR'));

        $this->assertSame('EUR', $currencies->default()->key());
    }

    public function testWithCurrenciesMethodUsesFirstAsDefaultIfDefaultIsRemoved()
    {
        $currencies = new Currencies($this->createCurrency(key: 'CHF'), $this->createCurrency(key: 'EUR'))
            ->withDefault(key: 'EUR')
            ->withCurrencies($this->createCurrency(key: 'USD'), $this->createCurrency(key: 'CHF'));

        $this->assertSame('USD', $currencies->default()->key());
    }

    public function testWithAddedCurrencyMethodAddsCurrencies()
    {
        $chf = $this->createCurrency(key: 'CHF');
        $eur = $this->createCurrency(key: 'EUR');
        $usd = $this->createCurrency(key: 'USD');

        $currencies = new Currencies($chf);
        $newCurrencies = $currencies->withAddedCurrency($eur, $usd);

        $this->assertNotSame($currencies, $newCurrencies);
        $this->assertSame(['CHF' => $chf], $currencies->all());
        $this->assertSame(['CHF' => $chf, 'EUR' => $eur, 'USD' => $usd], $newCurrencies->all());
    }

    public function testWithAddedCurrencyMethodReplacesCurrencyOfSameKeyAtItsPosition()
    {
        $chf = $this->createCurrency(key: 'CHF', name: 'Franc');
        $eur = $this->createCurrency(key: 'EUR');
        $otherChf = $this->createCurrency(key: 'CHF', name: 'Swiss Franc');

        $currencies = new Currencies($chf, $eur)->withAddedCurrency($otherChf);

        $this->assertSame(['CHF' => $otherChf, 'EUR' => $eur], $currencies->all());
    }

    public function testHasMethod()
    {
        $currencies = new Currencies($this->createCurrency(key: 'CHF'));

        $this->assertTrue($currencies->has(key: 'CHF'));
        $this->assertFalse($currencies->has(key: 'EUR'));

        // case-sensitive, 'chf' is another currency:
        $this->assertFalse($currencies->has(key: 'chf'));
        $this->assertFalse($currencies->has(key: 'Chf'));
    }

    public function testGetMethod()
    {
        $chf = $this->createCurrency(key: 'CHF');

        $currencies = new Currencies($chf);

        $this->assertSame($chf, $currencies->get(key: 'CHF'));
        $this->assertNull($currencies->get(key: 'EUR'));

        // case-sensitive, 'chf' is another currency:
        $this->assertNull($currencies->get(key: 'chf'));
    }

    public function testAllMethodReturnsCurrenciesByKeyInOrder()
    {
        $eur = $this->createCurrency(key: 'EUR');
        $chf = $this->createCurrency(key: 'CHF');

        $currencies = new Currencies($eur, $chf);

        $this->assertSame(['EUR', 'CHF'], array_keys($currencies->all()));
    }

    public function testOnlyMethod()
    {
        $chf = $this->createCurrency(key: 'CHF');
        $eur = $this->createCurrency(key: 'EUR');
        $usd = $this->createCurrency(key: 'USD');

        $currencies = new Currencies($chf, $eur, $usd);
        $newCurrencies = $currencies->only('USD', 'CHF', 'GBP');

        $this->assertNotSame($currencies, $newCurrencies);
        $this->assertCount(3, $currencies);
        $this->assertSame(['CHF' => $chf, 'USD' => $usd], $newCurrencies->all());
    }

    public function testOnlyMethodWithoutKeysReturnsNoCurrencies()
    {
        $currencies = new Currencies($this->createCurrency(key: 'CHF'))->only();

        $this->assertSame([], $currencies->all());
    }

    public function testExceptMethod()
    {
        $chf = $this->createCurrency(key: 'CHF');
        $eur = $this->createCurrency(key: 'EUR');
        $usd = $this->createCurrency(key: 'USD');

        $currencies = new Currencies($chf, $eur, $usd);
        $newCurrencies = $currencies->except('EUR', 'GBP');

        $this->assertNotSame($currencies, $newCurrencies);
        $this->assertCount(3, $currencies);
        $this->assertSame(['CHF' => $chf, 'USD' => $usd], $newCurrencies->all());
    }

    public function testFilterMethodKeepsKeys()
    {
        $chf = $this->createCurrency(key: 'CHF', decimals: 2);
        $jpy = $this->createCurrency(key: 'JPY', decimals: 0);
        $eur = $this->createCurrency(key: 'EUR', decimals: 2);

        $currencies = new Currencies($chf, $jpy, $eur);
        $newCurrencies = $currencies->filter(fn (CurrencyInterface $currency): bool => $currency->decimals() === 2);

        $this->assertNotSame($currencies, $newCurrencies);
        $this->assertCount(3, $currencies);
        $this->assertSame(['CHF' => $chf, 'EUR' => $eur], $newCurrencies->all());
    }

    public function testFilterMethodUsesFirstAsDefaultIfDefaultIsFilteredOut()
    {
        $currencies = new Currencies($this->createCurrency(key: 'CHF'), $this->createCurrency(key: 'EUR'))
            ->filter(fn (CurrencyInterface $currency): bool => $currency->key() !== 'CHF');

        $this->assertSame('EUR', $currencies->default()->key());
    }

    public function testSortMethodKeepsKeys()
    {
        $chf = $this->createCurrency(key: 'CHF', name: 'Swiss Franc');
        $eur = $this->createCurrency(key: 'EUR', name: 'Euro');

        $currencies = new Currencies($chf, $eur);
        $newCurrencies = $currencies->sort(fn (CurrencyInterface $a, CurrencyInterface $b): int => $a->name() <=> $b->name());

        $this->assertNotSame($currencies, $newCurrencies);
        $this->assertSame(['CHF', 'EUR'], array_keys($currencies->all()));
        $this->assertSame(['EUR' => $eur, 'CHF' => $chf], $newCurrencies->all());
    }

    public function testSortMethodKeepsFirstAsDefault()
    {
        $currencies = new Currencies(
            $this->createCurrency(key: 'CHF', name: 'Swiss Franc'),
            $this->createCurrency(key: 'EUR', name: 'Euro'),
        )->sort(fn (CurrencyInterface $a, CurrencyInterface $b): int => $a->name() <=> $b->name());

        $this->assertSame('EUR', $currencies->first()?->key());
        $this->assertSame('CHF', $currencies->default()->key());
    }

    public function testSortMethodKeepsSetDefault()
    {
        $currencies = new Currencies(
            $this->createCurrency(key: 'CHF', name: 'Swiss Franc'),
            $this->createCurrency(key: 'EUR', name: 'Euro'),
            $this->createCurrency(key: 'USD', name: 'US Dollar'),
        )
            ->withDefault(key: 'EUR')
            ->sort(fn (CurrencyInterface $a, CurrencyInterface $b): int => $b->name() <=> $a->name());

        $this->assertSame('USD', $currencies->first()?->key());
        $this->assertSame('EUR', $currencies->default()->key());
    }

    public function testSortMethodWithoutCurrencies()
    {
        $currencies = new Currencies()->sort(fn (CurrencyInterface $a, CurrencyInterface $b): int => $a->name() <=> $b->name());

        $this->assertSame([], $currencies->all());
    }

    public function testToArrayMethod()
    {
        $currencies = new Currencies(
            $this->createCurrency(key: 'CHF', name: 'Swiss Franc'),
            $this->createCurrency(key: 'EUR', name: 'Euro'),
        )->withDefault(key: 'EUR');

        $storedCurrencies = $currencies->toArray();

        $this->assertSame(['CHF', 'EUR'], array_keys($storedCurrencies));
        $this->assertSame('Swiss Franc', $storedCurrencies['CHF']['name']);
        $this->assertFalse($storedCurrencies['CHF']['default']);
        $this->assertTrue($storedCurrencies['EUR']['default']);
    }

    public function testToArrayMethodContainsToArrayOfEachCurrency()
    {
        $chf = $this->createCurrency(key: 'CHF', name: 'Swiss Franc');

        $storedCurrencies = new Currencies($chf)->toArray();

        $this->assertSame([...$chf->toArray(), 'default' => true], $storedCurrencies['CHF']);
    }

    public function testToArrayMethodWithoutCurrencies()
    {
        $this->assertSame([], new Currencies()->toArray());
    }

    public function testJsonSerializeMethod()
    {
        $currencies = new Currencies($this->createCurrency(key: 'CHF'), $this->createCurrency(key: 'EUR'));

        $this->assertSame($currencies->toArray(), $currencies->jsonSerialize());
        $this->assertSame(json_encode($currencies->toArray()), json_encode($currencies));
    }

    public function testCountMethod()
    {
        $this->assertSame(0, new Currencies()->count());
        $this->assertSame(2, new Currencies($this->createCurrency(key: 'CHF'), $this->createCurrency(key: 'EUR'))->count());
        $this->assertCount(2, new Currencies($this->createCurrency(key: 'CHF'), $this->createCurrency(key: 'EUR')));
    }

    public function testGetIteratorMethod()
    {
        $chf = $this->createCurrency(key: 'CHF');
        $eur = $this->createCurrency(key: 'EUR');

        $iterated = [];

        foreach (new Currencies($chf, $eur) as $key => $currency) {
            $iterated[$key] = $currency;
        }

        $this->assertSame(['CHF' => $chf, 'EUR' => $eur], $iterated);
    }

    public function testWithDefaultMethod()
    {
        $currencies = new Currencies($this->createCurrency(key: 'CHF'), $this->createCurrency(key: 'EUR'));
        $newCurrencies = $currencies->withDefault(key: 'EUR');

        $this->assertNotSame($currencies, $newCurrencies);
        $this->assertSame('CHF', $currencies->default()->key());
        $this->assertSame('EUR', $newCurrencies->default()->key());
    }

    public function testWithDefaultMethodThrowsInvalidArgumentExceptionIfKeyIsUnknown()
    {
        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('Default currency [USD] does not exist');

        new Currencies($this->createCurrency(key: 'CHF'))->withDefault(key: 'USD');
    }

    public function testWithDefaultMethodThrowsInvalidArgumentExceptionIfKeyHasOtherCase()
    {
        $this->expectException(InvalidArgumentException::class);

        new Currencies($this->createCurrency(key: 'CHF'))->withDefault(key: 'chf');
    }

    public function testDefaultMethodReturnsFirstIfNoneIsSet()
    {
        $eur = $this->createCurrency(key: 'EUR');

        $currencies = new Currencies($eur, $this->createCurrency(key: 'CHF'));

        $this->assertSame($eur, $currencies->default());
    }

    public function testDefaultMethodReturnsFirstIfDefaultIsRemoved()
    {
        $currencies = new Currencies($this->createCurrency(key: 'CHF'), $this->createCurrency(key: 'EUR'))
            ->withDefault(key: 'CHF')
            ->except('CHF');

        $this->assertSame('EUR', $currencies->default()->key());
    }

    public function testDefaultMethodReturnsDefaultAgainIfReAdded()
    {
        $chf = $this->createCurrency(key: 'CHF');

        $currencies = new Currencies($this->createCurrency(key: 'EUR'), $chf)
            ->withDefault(key: 'CHF')
            ->except('CHF')
            ->withAddedCurrency($chf);

        $this->assertSame('CHF', $currencies->default()->key());
    }

    public function testDefaultMethodThrowsLogicExceptionWithoutCurrencies()
    {
        $this->expectException(LogicException::class);
        $this->expectExceptionMessage('No default currency, there are no currencies');

        new Currencies()->default();
    }

    public function testFirstMethod()
    {
        $eur = $this->createCurrency(key: 'EUR');

        $this->assertSame($eur, new Currencies($eur, $this->createCurrency(key: 'CHF'))->first());
        $this->assertNull(new Currencies()->first());
    }

    private function createCurrency(string $key, string $name = '', int $decimals = 2): CurrencyInterface
    {
        return new CurrencyFactory()->createCurrency(key: $key, name: $name, decimals: $decimals);
    }
}