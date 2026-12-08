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
use Tobento\Service\Money\Currency\CurrencyFactory;
use Tobento\Service\Money\Currency\CurrencyInterface;
use Tobento\Service\Money\Currency\CurrentCurrency;
use Tobento\Service\Money\Currency\CurrentCurrencyInterface;

class CurrentCurrencyTest extends TestCase
{
    public function testThatImplementsInterfaces()
    {
        $currentCurrency = new CurrentCurrency(currency: new CurrencyFactory()->createCurrency(key: 'CHF'));

        $this->assertInstanceOf(CurrentCurrencyInterface::class, $currentCurrency);
    }

    public function testCurrencyMethodReturnsSameCurrency()
    {
        $currency = new CurrencyFactory()->createCurrency(key: 'CHF');

        $currentCurrency = new CurrentCurrency(currency: $currency);

        $this->assertInstanceOf(CurrencyInterface::class, $currentCurrency->currency());
        $this->assertSame($currency, $currentCurrency->currency());
    }

    public function testKeyMethodReturnsKeyOfCurrency()
    {
        $currentCurrency = new CurrentCurrency(currency: new CurrencyFactory()->createCurrency(key: 'EUR'));

        $this->assertSame('EUR', $currentCurrency->key());
    }
}