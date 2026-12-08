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
use Tobento\Service\Money\Currency\CurrenciesInterface;
use Tobento\Service\Money\Currency\CurrencyInterface;
use Tobento\Service\Money\Currency\CurrentCurrencyInterface;
use Tobento\Service\Money\Currency\ResolvingCurrentCurrency;
use Tobento\Service\Money\Exception\LogicException;

class ResolvingCurrentCurrencyTest extends TestCase
{
    public function testThatImplementsInterfaces()
    {
        $this->assertInstanceOf(CurrentCurrencyInterface::class, new ResolvingCurrentCurrency($this->createCurrencies()));
    }

    public function testConstructorDoesNotCallSources()
    {
        $calls = 0;

        new ResolvingCurrentCurrency(
            $this->createCurrencies(),
            function () use (&$calls): string {
                $calls++;
                return 'EUR';
            },
        );

        $this->assertSame(0, $calls);
    }

    public function testCurrencyMethodReturnsCurrencyOfSource()
    {
        $currencies = $this->createCurrencies();

        $currentCurrency = new ResolvingCurrentCurrency($currencies, fn (): string => 'EUR');

        $this->assertInstanceOf(CurrencyInterface::class, $currentCurrency->currency());
        $this->assertSame($currencies->get(key: 'EUR'), $currentCurrency->currency());
    }

    public function testCurrencyMethodReturnsDefaultWithoutSources()
    {
        $currentCurrency = new ResolvingCurrentCurrency($this->createCurrencies());

        $this->assertSame('CHF', $currentCurrency->currency()->key());
    }

    public function testCurrencyMethodReturnsDefaultIfNoSourceMatches()
    {
        $currentCurrency = new ResolvingCurrentCurrency(
            $this->createCurrencies(),
            fn (): null => null,
            fn (): string => 'GBP',
        );

        $this->assertSame('CHF', $currentCurrency->currency()->key());
    }

    public function testCurrencyMethodUsesFirstSourceWithExistingCurrency()
    {
        $currentCurrency = new ResolvingCurrentCurrency(
            $this->createCurrencies(),
            fn (): string => 'USD',
            fn (): string => 'EUR',
        );

        $this->assertSame('USD', $currentCurrency->currency()->key());
    }

    public function testCurrencyMethodSkipsSourcesWithoutExistingCurrency()
    {
        $currentCurrency = new ResolvingCurrentCurrency(
            $this->createCurrencies(),
            // not allowed, e.g. an old key in the session:
            fn (): string => 'GBP',
            fn (): null => null,
            fn (): string => 'EUR',
        );

        $this->assertSame('EUR', $currentCurrency->currency()->key());
    }

    public function testCurrencyMethodSkipsInvalidKeys()
    {
        $currentCurrency = new ResolvingCurrentCurrency(
            $this->createCurrencies(),
            fn (): string => '',
            fn (): int => 978,
            fn (): array => ['EUR'],
            fn (): bool => true,
            fn (): string => 'USD',
        );

        $this->assertSame('USD', $currentCurrency->currency()->key());
    }

    public function testCurrencyMethodIsCaseSensitive()
    {
        $currentCurrency = new ResolvingCurrentCurrency(
            $this->createCurrencies(),
            // 'eur' is another currency, normalize keys of input in the source:
            fn (): string => 'eur',
        );

        $this->assertSame('CHF', $currentCurrency->currency()->key());
    }

    public function testCurrencyMethodDoesNotCallSourcesAfterMatch()
    {
        $calls = 0;

        $currentCurrency = new ResolvingCurrentCurrency(
            $this->createCurrencies(),
            fn (): string => 'EUR',
            function () use (&$calls): string {
                $calls++;
                return 'USD';
            },
        );

        $currentCurrency->currency();

        $this->assertSame(0, $calls);
    }

    public function testCurrencyMethodResolvesOnce()
    {
        $calls = 0;
        $key = 'EUR';

        $currentCurrency = new ResolvingCurrentCurrency(
            $this->createCurrencies(),
            function () use (&$calls, &$key): string {
                $calls++;
                return $key;
            },
        );

        $this->assertSame('EUR', $currentCurrency->currency()->key());

        // a changed source after the first use, e.g. the session, does not change it:
        $key = 'USD';

        $this->assertSame('EUR', $currentCurrency->currency()->key());
        $this->assertSame('EUR', $currentCurrency->key());
        $this->assertSame(1, $calls);
    }

    public function testCurrencyMethodThrowsLogicExceptionWithoutCurrencies()
    {
        $this->expectException(LogicException::class);
        $this->expectExceptionMessage('No default currency, there are no currencies');

        new ResolvingCurrentCurrency(new Currencies(), fn (): string => 'EUR')->currency();
    }

    public function testKeyMethod()
    {
        $currentCurrency = new ResolvingCurrentCurrency($this->createCurrencies(), fn (): string => 'USD');

        $this->assertSame('USD', $currentCurrency->key());
    }

    public function testKeyMethodResolvesOnFirstUse()
    {
        $calls = 0;

        $currentCurrency = new ResolvingCurrentCurrency(
            $this->createCurrencies(),
            function () use (&$calls): string {
                $calls++;
                return 'EUR';
            },
        );

        $this->assertSame('EUR', $currentCurrency->key());
        $this->assertSame('EUR', $currentCurrency->currency()->key());
        $this->assertSame(1, $calls);
    }

    private function createCurrencies(): CurrenciesInterface
    {
        return new CurrenciesFactory()->createCurrenciesFromArray(currencies: [
            ['key' => 'CHF', 'default' => true],
            ['key' => 'EUR'],
            ['key' => 'USD'],
        ]);
    }
}