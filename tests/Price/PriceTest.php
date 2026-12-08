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

namespace Tobento\Service\Money\Test\Price;

use PHPUnit\Framework\TestCase;
use Tobento\Service\Money\Currency\ExchangeRate;
use Tobento\Service\Money\Exception\InvalidArgumentException;
use Tobento\Service\Money\Number\Number;
use Tobento\Service\Money\Price\Price;
use Tobento\Service\Money\Price\PriceInterface;
use Tobento\Service\Money\Price\PriceUnit;
use Tobento\Service\Money\Tax\NullTax;
use Tobento\Service\Money\Tax\Tax;
use DateTimeImmutable;
use JsonSerializable;

class PriceTest extends TestCase
{
    public function testThatImplementsInterfaces()
    {
        $price = $this->price();

        $this->assertInstanceOf(PriceInterface::class, $price);
        $this->assertInstanceOf(JsonSerializable::class, $price);
    }

    public function testConstructorThrowsInvalidArgumentExceptionIfCurrencyKeyIsEmpty()
    {
        $this->expectException(InvalidArgumentException::class);

        $this->price(currencyKey: ' ');
    }

    public function testConstructorThrowsInvalidArgumentExceptionIfExchangeRateIsNotToTheCurrency()
    {
        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('Exchange rate [CHF to USD] does not match the price currency [EUR]');

        $this->price(currencyKey: 'EUR', exchangeRate: $this->exchangeRate(to: 'USD'));
    }

    public function testConstructorThrowsInvalidArgumentExceptionIfExchangeRateCurrencyDiffersInCase()
    {
        $this->expectException(InvalidArgumentException::class);

        // currency keys are compared exactly:
        $this->price(currencyKey: 'EUR', exchangeRate: $this->exchangeRate(to: 'eur'));
    }

    public function testDefaultValues()
    {
        $price = $this->price();

        $this->assertSame('regular', $price->type());
        $this->assertTrue($price->usesGross());
        $this->assertFalse($price->hasDiscount());
        $this->assertNull($price->percentage());
        $this->assertInstanceOf(NullTax::class, $price->tax());
        $this->assertFalse($price->hasTax());
        $this->assertNull($price->exchangeRate());
        $this->assertNull($price->unit());
        $this->assertSame(1, $price->quantity());
        $this->assertNull($price->countryKey());
        $this->assertNull($price->roleKey());
        $this->assertNull($price->from());
        $this->assertNull($price->to());
        $this->assertTrue($price->active());
        $this->assertSame(0, $price->priority());
        $this->assertSame([], $price->meta());
    }

    public function testTypeMethod()
    {
        $this->assertSame('discount', $this->price(type: 'discount')->type());
    }

    public function testGetMethodReturnsGrossIfUsesGross()
    {
        $this->assertSame('10.80', $this->price(usesGross: true)->get()->value());
    }

    public function testGetMethodReturnsNetIfNotUsesGross()
    {
        $this->assertSame('10.00', $this->price(usesGross: false)->get()->value());
    }

    public function testGetMethodReturnsDiscountAmount()
    {
        $price = $this->discountedPrice(usesGross: true);

        $this->assertSame('8.64', $price->get()->value());
        $this->assertSame('8.00', $price->withUsesGross(false)->get()->value());
    }

    public function testRegularMethod()
    {
        $price = $this->discountedPrice(usesGross: true);

        $this->assertSame('10.80', $price->regular()->value());
        $this->assertSame('10.00', $price->withUsesGross(false)->regular()->value());
    }

    public function testGrossMethod()
    {
        $gross = new Number('10.80');

        $this->assertSame($gross, $this->price(gross: $gross)->gross());
    }

    public function testNetMethod()
    {
        $net = new Number('10.00');

        $this->assertSame($net, $this->price(net: $net)->net());
    }

    public function testHasDiscountMethodReturnsTrue()
    {
        $this->assertTrue($this->discountedPrice()->hasDiscount());
    }

    public function testHasDiscountMethodReturnsTrueIfOnlyNetDiffers()
    {
        $this->assertTrue($this->price(discountNet: new Number('8.00'))->hasDiscount());
    }

    public function testHasDiscountMethodReturnsFalseIfDiscountEqualsRegular()
    {
        // same amount with another scale:
        $price = $this->price(discountGross: new Number('10.8'), discountNet: new Number('10'));

        $this->assertFalse($price->hasDiscount());
    }

    public function testDiscountGrossMethod()
    {
        $discountGross = new Number('8.64');

        $this->assertSame($discountGross, $this->price(discountGross: $discountGross)->discountGross());
    }

    public function testDiscountGrossMethodReturnsGrossIfNoDiscount()
    {
        $price = $this->price();

        $this->assertSame($price->gross(), $price->discountGross());
    }

    public function testDiscountNetMethod()
    {
        $discountNet = new Number('8.00');

        $this->assertSame($discountNet, $this->price(discountNet: $discountNet)->discountNet());
    }

    public function testDiscountNetMethodReturnsNetIfNoDiscount()
    {
        $price = $this->price();

        $this->assertSame($price->net(), $price->discountNet());
    }

    public function testDiscountPercentageMethod()
    {
        $this->assertSame('20', $this->discountedPrice()->discountPercentage()->value());
    }

    public function testDiscountPercentageMethodIsUnrounded()
    {
        $price = $this->price(gross: new Number('3.00'), net: new Number('3.00'), discountGross: new Number('2.00'), discountNet: new Number('2.00'));

        $this->assertSame('33.3333333333333333', $price->discountPercentage()->value());
    }

    public function testDiscountPercentageMethodReturnsZeroIfNoDiscount()
    {
        $this->assertSame('0', $this->price()->discountPercentage()->value());
    }

    public function testDiscountPercentageMethodUsesNetIfGrossIsZero()
    {
        $price = $this->price(gross: new Number('0'), net: new Number('10.00'), discountGross: new Number('0'), discountNet: new Number('5.00'));

        $this->assertSame('50', $price->discountPercentage()->value());
    }

    public function testDiscountPercentageMethodReturnsZeroIfRegularIsZero()
    {
        // no division by zero, e.g. a free item with a negative discount amount:
        $price = $this->price(gross: new Number('0'), net: new Number('0'), discountGross: new Number('-1.00'), discountNet: new Number('-1.00'));

        $this->assertTrue($price->hasDiscount());
        $this->assertSame('0', $price->discountPercentage()->value());
    }

    public function testPercentageMethod()
    {
        $percentage = new Number('20');

        $this->assertSame($percentage, $this->discountedPrice(percentage: $percentage)->percentage());
    }

    public function testPercentageMethodReturnsNullIfNoDiscount()
    {
        $this->assertNull($this->price(percentage: new Number('20'))->percentage());
    }

    public function testSavingsMethod()
    {
        $price = $this->discountedPrice(usesGross: true);

        $this->assertSame('2.16', $price->savings()->value());
        $this->assertSame('2.00', $price->withUsesGross(false)->savings()->value());
    }

    public function testSavingsMethodReturnsZeroIfNoDiscount()
    {
        $this->assertSame('0.00', $this->price()->savings()->value());
    }

    public function testTaxMethod()
    {
        $tax = $this->tax();

        $this->assertInstanceOf(Tax::class, $this->price(tax: $tax)->tax());
        $this->assertSame($tax, $this->price(tax: $tax)->tax());
    }

    public function testHasTaxMethodReturnsTrue()
    {
        $this->assertTrue($this->price(tax: $this->tax())->hasTax());
    }

    public function testHasTaxMethodReturnsFalseForNullTax()
    {
        $this->assertFalse($this->price(tax: new NullTax())->hasTax());
    }

    public function testTaxAmountMethod()
    {
        $this->assertSame('0.80', $this->price()->taxAmount()->value());
        $this->assertSame('0.64', $this->discountedPrice()->taxAmount()->value());
    }

    public function testRegularTaxAmountMethod()
    {
        $this->assertSame('0.80', $this->discountedPrice()->regularTaxAmount()->value());
    }

    public function testUsesGrossMethod()
    {
        $this->assertFalse($this->price(usesGross: false)->usesGross());
    }

    public function testWithUsesGrossMethod()
    {
        $price = $this->price();
        $newPrice = $price->withUsesGross(false);

        $this->assertNotSame($price, $newPrice);
        $this->assertTrue($price->usesGross());
        $this->assertFalse($newPrice->usesGross());
    }

    public function testWithoutDiscountMethod()
    {
        $price = $this->discountedPrice(percentage: new Number('20'));
        $newPrice = $price->withoutDiscount();

        $this->assertNotSame($price, $newPrice);
        $this->assertTrue($price->hasDiscount());
        $this->assertFalse($newPrice->hasDiscount());
        $this->assertSame($newPrice->gross(), $newPrice->discountGross());
        $this->assertSame($newPrice->net(), $newPrice->discountNet());
        $this->assertNull($newPrice->percentage());
    }

    public function testWithoutDiscountMethodRemovesPercentage()
    {
        // a percentage does not come back with a new discount:
        $newPrice = $this->discountedPrice(percentage: new Number('20'))->withoutDiscount();

        $this->assertArrayNotHasKey('percentage', $newPrice->toArray());
    }

    public function testWithTypeMethod()
    {
        $price = $this->price();
        $newPrice = $price->withType('break');

        $this->assertNotSame($price, $newPrice);
        $this->assertSame('regular', $price->type());
        $this->assertSame('break', $newPrice->type());
    }

    public function testCurrencyKeyMethod()
    {
        $this->assertSame('EUR', $this->price(currencyKey: 'EUR')->currencyKey());
    }

    public function testExchangeRateMethod()
    {
        $exchangeRate = $this->exchangeRate(to: 'EUR');
        $price = $this->price(currencyKey: 'EUR', exchangeRate: $exchangeRate);

        $this->assertInstanceOf(ExchangeRate::class, $price->exchangeRate());
        $this->assertSame($exchangeRate, $price->exchangeRate());
    }

    public function testWithExchangeRateMethod()
    {
        $exchangeRate = $this->exchangeRate(to: 'EUR');
        $price = $this->price(currencyKey: 'EUR');
        $newPrice = $price->withExchangeRate($exchangeRate);

        $this->assertNotSame($price, $newPrice);
        $this->assertNull($price->exchangeRate());
        $this->assertSame($exchangeRate, $newPrice->exchangeRate());
        $this->assertNull($newPrice->withExchangeRate(null)->exchangeRate());
    }

    public function testWithExchangeRateMethodDoesNotConvertAmounts()
    {
        $newPrice = $this->price(currencyKey: 'EUR')->withExchangeRate($this->exchangeRate(to: 'EUR'));

        $this->assertSame('10.80', $newPrice->gross()->value());
        $this->assertSame('10.00', $newPrice->net()->value());
    }

    public function testWithExchangeRateMethodThrowsInvalidArgumentExceptionIfNotToTheCurrency()
    {
        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('Exchange rate [CHF to EUR] does not match the price currency [USD]');

        $this->price(currencyKey: 'USD')->withExchangeRate($this->exchangeRate(to: 'EUR'));
    }

    public function testUnitMethod()
    {
        $unit = $this->unit();
        $price = $this->price(unit: $unit);

        $this->assertInstanceOf(PriceUnit::class, $price->unit());
        $this->assertSame($unit, $price->unit());
    }

    public function testWithUnitMethod()
    {
        $unit = $this->unit();
        $price = $this->price();
        $newPrice = $price->withUnit($unit);

        $this->assertNotSame($price, $newPrice);
        $this->assertNull($price->unit());
        $this->assertSame($unit, $newPrice->unit());
        $this->assertNull($newPrice->withUnit(null)->unit());
    }

    public function testWithUnitMethodDoesNotRecalculateAmounts()
    {
        $newPrice = $this->price()->withUnit($this->unit());

        $this->assertSame('10.80', $newPrice->gross()->value());
        $this->assertSame('10.00', $newPrice->net()->value());
    }

    public function testCountryKeyMethod()
    {
        $this->assertSame('CH', $this->price(countryKey: 'CH')->countryKey());
    }

    public function testWithCountryKeyMethod()
    {
        $price = $this->price();
        $newPrice = $price->withCountryKey('CH');

        $this->assertNotSame($price, $newPrice);
        $this->assertNull($price->countryKey());
        $this->assertSame('CH', $newPrice->countryKey());
        $this->assertNull($newPrice->withCountryKey(null)->countryKey());
    }

    public function testRoleKeyMethod()
    {
        $this->assertSame('business', $this->price(roleKey: 'business')->roleKey());
    }

    public function testWithRoleKeyMethod()
    {
        $price = $this->price();
        $newPrice = $price->withRoleKey('business');

        $this->assertNotSame($price, $newPrice);
        $this->assertNull($price->roleKey());
        $this->assertSame('business', $newPrice->roleKey());
        $this->assertNull($newPrice->withRoleKey(null)->roleKey());
    }

    public function testQuantityMethod()
    {
        $this->assertSame(10, $this->price(quantity: 10)->quantity());
    }

    public function testWithQuantityMethod()
    {
        $price = $this->price();
        $newPrice = $price->withQuantity(10);

        $this->assertNotSame($price, $newPrice);
        $this->assertSame(1, $price->quantity());
        $this->assertSame(10, $newPrice->quantity());
    }

    public function testFromMethod()
    {
        $from = new DateTimeImmutable('2026-01-01');

        $this->assertSame($from, $this->price(from: $from)->from());
    }

    public function testWithFromMethod()
    {
        $from = new DateTimeImmutable('2026-01-01');
        $price = $this->price();
        $newPrice = $price->withFrom($from);

        $this->assertNotSame($price, $newPrice);
        $this->assertNull($price->from());
        $this->assertSame($from, $newPrice->from());
        $this->assertNull($newPrice->withFrom(null)->from());
    }

    public function testToMethod()
    {
        $to = new DateTimeImmutable('2026-12-31');

        $this->assertSame($to, $this->price(to: $to)->to());
    }

    public function testWithToMethod()
    {
        $to = new DateTimeImmutable('2026-12-31');
        $price = $this->price();
        $newPrice = $price->withTo($to);

        $this->assertNotSame($price, $newPrice);
        $this->assertNull($price->to());
        $this->assertSame($to, $newPrice->to());
        $this->assertNull($newPrice->withTo(null)->to());
    }

    public function testActiveMethod()
    {
        $this->assertFalse($this->price(active: false)->active());
    }

    public function testWithActiveMethod()
    {
        $price = $this->price();
        $newPrice = $price->withActive(false);

        $this->assertNotSame($price, $newPrice);
        $this->assertTrue($price->active());
        $this->assertFalse($newPrice->active());
    }

    public function testPriorityMethod()
    {
        $this->assertSame(-5, $this->price(priority: -5)->priority());
    }

    public function testWithPriorityMethod()
    {
        $price = $this->price();
        $newPrice = $price->withPriority(10);

        $this->assertNotSame($price, $newPrice);
        $this->assertSame(0, $price->priority());
        $this->assertSame(10, $newPrice->priority());
    }

    public function testMetaMethod()
    {
        $this->assertSame(['label' => 'Spring sale'], $this->price(meta: ['label' => 'Spring sale'])->meta());
    }

    public function testMetaValueMethod()
    {
        $price = $this->price(meta: ['label' => 'Spring sale', 'note' => null]);

        $this->assertSame('Spring sale', $price->metaValue('label'));
        $this->assertNull($price->metaValue('missing'));
        $this->assertSame('default', $price->metaValue('missing', 'default'));
    }

    public function testMetaValueMethodReturnsNullValueInsteadOfDefault()
    {
        // an existing key with null is not missing:
        $this->assertNull($this->price(meta: ['note' => null])->metaValue('note', 'default'));
    }

    public function testWithMetaMethod()
    {
        $price = $this->price(meta: ['label' => 'Spring sale']);
        $newPrice = $price->withMeta(['note' => 'Gift']);

        $this->assertNotSame($price, $newPrice);
        $this->assertSame(['label' => 'Spring sale'], $price->meta());
        // replaces, does not merge:
        $this->assertSame(['note' => 'Gift'], $newPrice->meta());
    }

    public function testToArrayMethod()
    {
        $this->assertSame(
            [
                'type' => 'regular',
                'net' => '10.00',
                'gross' => '10.80',
                'tax_id' => 0,
                'currency_key' => 'CHF',
                'country_key' => null,
                'role_key' => null,
                'quantity' => 1,
                'from' => null,
                'to' => null,
                'active' => true,
                'priority' => 0,
                'meta' => [],
            ],
            $this->price()->toArray()
        );
    }

    public function testToArrayMethodWithAllValues()
    {
        $price = $this->price(
            currencyKey: 'EUR',
            exchangeRate: $this->exchangeRate(to: 'EUR'),
            discountGross: new Number('8.64'),
            discountNet: new Number('8.00'),
            tax: $this->tax(),
            type: 'discount',
            unit: $this->unit(),
            quantity: 10,
            countryKey: 'CH',
            roleKey: 'business',
            from: new DateTimeImmutable('2026-01-01 00:00:00+01:00'),
            to: new DateTimeImmutable('2026-12-31 23:59:59+01:00'),
            active: false,
            priority: 10,
            meta: ['label' => 'Spring sale'],
        );

        $this->assertSame(
            [
                'type' => 'discount',
                'net' => '10.00',
                'gross' => '10.80',
                'discount_net' => '8.00',
                'discount_gross' => '8.64',
                'tax_id' => 1,
                'tax' => ['id' => 1, 'rate' => '8.0', 'name' => 'Standard'],
                'currency_key' => 'EUR',
                'exchange_rate' => ['from' => 'CHF', 'to' => 'EUR', 'rate' => '0.95', 'date' => null],
                'unit' => ['size' => '250', 'per' => '100', 'label' => 'g'],
                'country_key' => 'CH',
                'role_key' => 'business',
                'quantity' => 10,
                'from' => '2026-01-01T00:00:00+01:00',
                'to' => '2026-12-31T23:59:59+01:00',
                'active' => false,
                'priority' => 10,
                'meta' => ['label' => 'Spring sale'],
            ],
            $price->toArray()
        );
    }

    public function testToArrayMethodStoresPercentageInsteadOfDiscountAmounts()
    {
        $array = $this->discountedPrice(percentage: new Number('20'))->toArray();

        $this->assertSame('20', $array['percentage']);
        $this->assertArrayNotHasKey('discount_net', $array);
        $this->assertArrayNotHasKey('discount_gross', $array);
    }

    public function testToArrayMethodStoresNoPercentageIfNoDiscount()
    {
        $array = $this->price(percentage: new Number('20'))->toArray();

        $this->assertArrayNotHasKey('percentage', $array);
        $this->assertArrayNotHasKey('discount_net', $array);
        $this->assertArrayNotHasKey('discount_gross', $array);
    }

    public function testJsonSerializeMethod()
    {
        $price = $this->discountedPrice();

        $this->assertSame($price->toArray(), $price->jsonSerialize());
        $this->assertSame(json_encode($price->toArray()), json_encode($price));
    }

    private function price(mixed ...$parameters): Price
    {
        return new Price(...['gross' => new Number('10.80'), 'net' => new Number('10.00'), 'currencyKey' => 'CHF', ...$parameters]);
    }

    private function discountedPrice(mixed ...$parameters): Price
    {
        return $this->price(...['discountGross' => new Number('8.64'), 'discountNet' => new Number('8.00'), ...$parameters]);
    }

    private function tax(): Tax
    {
        return new Tax(id: 1, rate: new Number('8.0'), name: 'Standard');
    }

    private function exchangeRate(string $to): ExchangeRate
    {
        return new ExchangeRate(from: 'CHF', to: $to, rate: new Number('0.95'));
    }

    private function unit(): PriceUnit
    {
        return new PriceUnit(size: new Number('250'), per: new Number('100'), label: 'g');
    }
}