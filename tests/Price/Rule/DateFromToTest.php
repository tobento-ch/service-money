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

namespace Tobento\Service\Money\Test\Price\Rule;

use DateTimeImmutable;
use DateTimeZone;
use PHPUnit\Framework\TestCase;
use Tobento\Service\Money\Price\PriceFactory;
use Tobento\Service\Money\Price\PriceInterface;
use Tobento\Service\Money\Price\Rule\DateFromTo;
use Tobento\Service\Money\Price\Rule\RuleInterface;

class DateFromToTest extends TestCase
{
    public function testThatImplementsInterfaces()
    {
        $this->assertInstanceOf(RuleInterface::class, new DateFromTo());
    }

    public function testKeyMethod()
    {
        $this->assertSame('date.from.to', new DateFromTo()->key());
    }

    public function testMatchMethodMatchesPricesWithoutDates()
    {
        $this->assertSame(0, new DateFromTo()->match(price: $this->price(), quantity: null, attributes: []));
    }

    public function testMatchMethodWithFrom()
    {
        $rule = new DateFromTo(now: new DateTimeImmutable('2026-12-04 12:00:00'));

        $this->assertSame(0, $rule->match(price: $this->price(from: '2026-12-01'), quantity: null, attributes: []));
        $this->assertNull($rule->match(price: $this->price(from: '2026-12-05'), quantity: null, attributes: []));
    }

    public function testMatchMethodWithTo()
    {
        $rule = new DateFromTo(now: new DateTimeImmutable('2026-12-04 12:00:00'));

        $this->assertSame(0, $rule->match(price: $this->price(to: '2026-12-24 23:59:59'), quantity: null, attributes: []));
        $this->assertNull($rule->match(price: $this->price(to: '2026-12-03 23:59:59'), quantity: null, attributes: []));
    }

    public function testMatchMethodWithFromAndTo()
    {
        $price = $this->price(from: '2026-12-01', to: '2026-12-24 23:59:59');

        $this->assertSame(0, new DateFromTo(now: new DateTimeImmutable('2026-12-04'))->match(price: $price, quantity: null, attributes: []));
        $this->assertNull(new DateFromTo(now: new DateTimeImmutable('2026-11-30 23:59:59'))->match(price: $price, quantity: null, attributes: []));
        $this->assertNull(new DateFromTo(now: new DateTimeImmutable('2026-12-25'))->match(price: $price, quantity: null, attributes: []));
    }

    public function testMatchMethodIncludesFromAndTo()
    {
        $price = $this->price(from: '2026-12-01 00:00:00', to: '2026-12-24 23:59:59');

        $this->assertSame(0, new DateFromTo(now: new DateTimeImmutable('2026-12-01 00:00:00'))->match(price: $price, quantity: null, attributes: []));
        $this->assertSame(0, new DateFromTo(now: new DateTimeImmutable('2026-12-24 23:59:59'))->match(price: $price, quantity: null, attributes: []));
    }

    public function testMatchMethodComparesTheMomentAcrossTimezones()
    {
        // 2026-12-04 00:30 in Zurich is 2026-12-03 23:30 UTC:
        $price = $this->price(from: new DateTimeImmutable('2026-12-04 00:00:00', new DateTimeZone('Europe/Zurich')));
        $now = new DateTimeImmutable('2026-12-03 23:30:00', new DateTimeZone('UTC'));

        $this->assertSame(0, new DateFromTo(now: $now)->match(price: $price, quantity: null, attributes: []));
    }

    public function testMatchMethodUsesCurrentTimeWithoutNow()
    {
        $rule = new DateFromTo();

        $this->assertSame(0, $rule->match(price: $this->price(from: new DateTimeImmutable('-1 day')), quantity: null, attributes: []));
        $this->assertNull($rule->match(price: $this->price(from: new DateTimeImmutable('+1 day')), quantity: null, attributes: []));
    }

    private function price(mixed ...$parameters): PriceInterface
    {
        return new PriceFactory(defaultCurrencyKey: 'CHF')->createPrice(...['gross' => '10.00', ...$parameters]);
    }
}