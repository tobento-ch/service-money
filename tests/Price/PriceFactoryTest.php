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
use Tobento\Service\Money\Exception\PriceCreateException;
use Tobento\Service\Money\Number\Number;
use Tobento\Service\Money\Price\PriceCalculator;
use Tobento\Service\Money\Price\PriceCalculatorInterface;
use Tobento\Service\Money\Price\PriceFactory;
use Tobento\Service\Money\Price\PriceFactoryInterface;
use Tobento\Service\Money\Price\PriceInterface;
use Tobento\Service\Money\Price\PriceUnit;
use Tobento\Service\Money\Tax\CombinedTax;
use Tobento\Service\Money\Tax\NullTax;
use Tobento\Service\Money\Tax\Tax;
use Tobento\Service\Money\Tax\Taxes;
use Tobento\Service\Money\Tax\TaxesInterface;
use DateTime;
use DateTimeImmutable;
use DateTimeZone;

class PriceFactoryTest extends TestCase
{
    public function testThatImplementsInterfaces()
    {
        $this->assertInstanceOf(PriceFactoryInterface::class, $this->factory());
    }

    public function testConstructorThrowsInvalidArgumentExceptionIfDefaultCurrencyKeyIsEmpty()
    {
        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('Currency key must not be empty');

        new PriceFactory(defaultCurrencyKey: ' ');
    }

    public function testDefaultValues()
    {
        $factory = $this->factory();

        $this->assertInstanceOf(PriceCalculator::class, $factory->calculator());
        $this->assertSame('CHF', $factory->defaultCurrencyKey());
        $this->assertSame(date_default_timezone_get(), $factory->timezone()->getName());
        $this->assertInstanceOf(Taxes::class, $factory->taxes());
        $this->assertSame(0, $factory->taxes()->count());
        $this->assertTrue($factory->usesGross());
    }

    public function testWithCalculatorMethod()
    {
        $calculator = new PriceCalculator();
        $factory = $this->factory();
        $newFactory = $factory->withCalculator(calculator: $calculator);

        $this->assertNotSame($factory, $newFactory);
        $this->assertNotSame($calculator, $factory->calculator());
        $this->assertInstanceOf(PriceCalculatorInterface::class, $newFactory->calculator());
        $this->assertSame($calculator, $newFactory->calculator());
    }

    public function testWithDefaultCurrencyKeyMethod()
    {
        $factory = $this->factory();
        $newFactory = $factory->withDefaultCurrencyKey(currencyKey: 'EUR');

        $this->assertNotSame($factory, $newFactory);
        $this->assertSame('CHF', $factory->defaultCurrencyKey());
        $this->assertSame('EUR', $newFactory->defaultCurrencyKey());
        $this->assertSame('EUR', $newFactory->createPrice(gross: '10.00')->currencyKey());
    }

    public function testWithDefaultCurrencyKeyMethodThrowsInvalidArgumentExceptionIfEmpty()
    {
        $this->expectException(InvalidArgumentException::class);

        $this->factory()->withDefaultCurrencyKey(currencyKey: '');
    }

    public function testWithTimezoneMethod()
    {
        $timezone = new DateTimeZone('Asia/Tokyo');
        $factory = $this->factory();
        $newFactory = $factory->withTimezone(timezone: $timezone);

        $this->assertNotSame($factory, $newFactory);
        $this->assertSame(date_default_timezone_get(), $factory->timezone()->getName());
        $this->assertSame($timezone, $newFactory->timezone());
    }

    public function testWithTaxesMethod()
    {
        $taxes = new Taxes($this->tax());
        $factory = $this->factory();
        $newFactory = $factory->withTaxes(taxes: $taxes);

        $this->assertNotSame($factory, $newFactory);
        $this->assertSame(0, $factory->taxes()->count());
        $this->assertInstanceOf(TaxesInterface::class, $newFactory->taxes());
        $this->assertSame($taxes, $newFactory->taxes());
    }

    public function testWithUsesGrossMethod()
    {
        $factory = $this->factory();
        $newFactory = $factory->withUsesGross(usesGross: false);

        $this->assertNotSame($factory, $newFactory);
        $this->assertTrue($factory->usesGross());
        $this->assertFalse($newFactory->usesGross());
        $this->assertFalse($newFactory->createPrice(gross: '10.00')->usesGross());
    }

    public function testCreatePriceMethod()
    {
        $price = $this->factory()->createPrice(gross: '10.81', net: '10.00', tax: $this->tax());

        $this->assertInstanceOf(PriceInterface::class, $price);
        $this->assertSame('10.81', $price->gross()->value());
        $this->assertSame('10.00', $price->net()->value());
        $this->assertSame($this->tax()->identity(), $price->tax()->identity());
        $this->assertSame('CHF', $price->currencyKey());
        $this->assertFalse($price->hasDiscount());
    }

    public function testCreatePriceMethodDefaultValues()
    {
        $price = $this->factory()->createPrice();

        $this->assertSame('0', $price->gross()->value());
        $this->assertSame('0', $price->net()->value());
        $this->assertInstanceOf(NullTax::class, $price->tax());
        $this->assertSame('regular', $price->type());
        $this->assertSame('CHF', $price->currencyKey());
        $this->assertTrue($price->usesGross());
        $this->assertSame(1, $price->quantity());
        $this->assertTrue($price->active());
        $this->assertSame(0, $price->priority());
        $this->assertSame([], $price->meta());
        $this->assertNull($price->percentage());
        $this->assertNull($price->exchangeRate());
        $this->assertNull($price->unit());
    }

    public function testCreatePriceMethodCalculatesNetFromGross()
    {
        $price = $this->factory()->createPrice(gross: '10.81', tax: $this->tax());

        // unrounded, rounding is for the display and the totals:
        $this->assertSame('10', $price->net()->value());
    }

    public function testCreatePriceMethodCalculatesGrossFromNet()
    {
        $price = $this->factory()->createPrice(net: '9.99', tax: $this->tax());

        $this->assertSame('10.79919', $price->gross()->value());
    }

    public function testCreatePriceMethodWithoutTaxUsesSameAmount()
    {
        $price = $this->factory()->createPrice(gross: '10.00');

        $this->assertSame('10.00', $price->net()->value());
        $this->assertInstanceOf(NullTax::class, $price->tax());
    }

    public function testCreatePriceMethodKeepsGivenNetAndGross()
    {
        // not recalculated, e.g. a stored price with a rounded net amount:
        $price = $this->factory()->createPrice(gross: '10.81', net: '9.00', tax: $this->tax());

        $this->assertSame('9.00', $price->net()->value());
    }

    public function testCreatePriceMethodWithNumbers()
    {
        $factory = $this->factory();

        $this->assertSame('10', $factory->createPrice(gross: 10)->gross()->value());
        $this->assertSame('10.5', $factory->createPrice(gross: 10.5)->gross()->value());
        $this->assertSame('10.50', $factory->createPrice(gross: new Number('10.50'))->gross()->value());
    }

    public function testCreatePriceMethodResolvesTaxId()
    {
        $factory = $this->factory()->withTaxes(taxes: new Taxes($this->tax()));

        $this->assertSame('10', $factory->createPrice(gross: '10.81', tax: 1)->net()->value());
        // a stored id as string:
        $this->assertSame($this->tax()->identity(), $factory->createPrice(gross: '10.81', tax: '1')->tax()->identity());
    }

    public function testCreatePriceMethodWithUnknownTaxIdHasNoTax()
    {
        $price = $this->factory()->withTaxes(taxes: new Taxes($this->tax()))->createPrice(gross: '10.00', tax: 99);

        $this->assertInstanceOf(NullTax::class, $price->tax());
        $this->assertSame('10.00', $price->net()->value());
    }

    public function testCreatePriceMethodWithPercentage()
    {
        $price = $this->factory()->createPrice(gross: '10.81', tax: $this->tax(), percentage: '20');

        $this->assertTrue($price->hasDiscount());
        $this->assertSame('8.648', $price->discountGross()->value());
        $this->assertSame('8', $price->discountNet()->value());
        $this->assertSame('20', $price->percentage()->value());
    }

    public function testCreatePriceMethodWithZeroPercentageHasNoDiscount()
    {
        $price = $this->factory()->createPrice(gross: '10.00', percentage: '0.00');

        $this->assertFalse($price->hasDiscount());
        $this->assertNull($price->percentage());
    }

    public function testCreatePriceMethodWithDiscountGross()
    {
        $price = $this->factory()->createPrice(gross: '10.81', tax: $this->tax(), discountGross: '8.65');

        $this->assertSame('8.65', $price->discountGross()->value());
        $this->assertSame('8.001850138760407', $price->discountNet()->value());
        $this->assertNull($price->percentage());
    }

    public function testCreatePriceMethodWithDiscountNet()
    {
        $price = $this->factory()->createPrice(net: '10.00', tax: $this->tax(), discountNet: '8.00');

        $this->assertSame('8.648', $price->discountGross()->value());
        $this->assertSame('8.00', $price->discountNet()->value());
    }

    public function testCreatePriceMethodIgnoresPercentageWithDiscountAmount()
    {
        // the given amounts win, the percentage would not match them:
        $price = $this->factory()->createPrice(gross: '10.00', discountGross: '9.00', percentage: '20');

        $this->assertSame('9.00', $price->discountGross()->value());
        $this->assertNull($price->percentage());
    }

    public function testCreatePriceMethodWithAllParameters()
    {
        $exchangeRate = new ExchangeRate(from: 'CHF', to: 'EUR', rate: new Number('0.95'));
        $unit = new PriceUnit(size: new Number('250'), per: new Number('100'), label: 'g');

        $price = $this->factory()->createPrice(
            gross: '10.00',
            type: 'break',
            currencyKey: 'EUR',
            countryKey: 'CH',
            roleKey: 'business',
            quantity: 10,
            from: '2026-01-01',
            to: '2026-12-31',
            active: false,
            priority: 5,
            meta: ['label' => 'Spring sale'],
            exchangeRate: $exchangeRate,
            unit: $unit,
        );

        $this->assertSame('break', $price->type());
        $this->assertSame('EUR', $price->currencyKey());
        $this->assertSame('CH', $price->countryKey());
        $this->assertSame('business', $price->roleKey());
        $this->assertSame(10, $price->quantity());
        $this->assertSame('2026-01-01', $price->from()->format('Y-m-d'));
        $this->assertSame('2026-12-31', $price->to()->format('Y-m-d'));
        $this->assertFalse($price->active());
        $this->assertSame(5, $price->priority());
        $this->assertSame(['label' => 'Spring sale'], $price->meta());
        $this->assertSame($exchangeRate, $price->exchangeRate());
        $this->assertSame($unit, $price->unit());
    }

    public function testCreatePriceMethodParsesDatesInTimezone()
    {
        $price = $this->factory()->withTimezone(timezone: new DateTimeZone('Asia/Tokyo'))->createPrice(
            from: '2026-01-01 00:00:00',
            to: '2026-01-31 00:00:00+01:00',
        );

        $this->assertSame('2026-01-01T00:00:00+09:00', $price->from()->format('c'));
        // a given offset wins:
        $this->assertSame('2026-01-31T00:00:00+01:00', $price->to()->format('c'));
    }

    public function testCreatePriceMethodConvertsMutableDate()
    {
        $from = new DateTime('2026-01-01');
        $price = $this->factory()->createPrice(from: $from);

        $this->assertInstanceOf(DateTimeImmutable::class, $price->from());

        // a later change of the given date does not change the price:
        $from->modify('+1 day');
        $this->assertSame('2026-01-01', $price->from()->format('Y-m-d'));
    }

    public function testCreatePriceMethodThrowsPriceCreateExceptionIfInvalidNumber()
    {
        $this->expectException(PriceCreateException::class);

        $this->factory()->createPrice(gross: '10,00');
    }

    public function testCreatePriceMethodThrowsPriceCreateExceptionIfInvalidDate()
    {
        $this->expectException(PriceCreateException::class);
        $this->expectExceptionMessage('Invalid date [tomorrow at noon or so]');

        $this->factory()->createPrice(from: 'tomorrow at noon or so');
    }

    public function testCreatePriceMethodThrowsPriceCreateExceptionIfExchangeRateDoesNotMatch()
    {
        $this->expectException(PriceCreateException::class);

        $this->factory()->createPrice(gross: '10.00', currencyKey: 'USD', exchangeRate: new ExchangeRate(from: 'CHF', to: 'EUR', rate: new Number('0.95')));
    }

    public function testCreatePriceMethodThrowsPriceCreateExceptionIfCurrencyKeyIsEmpty()
    {
        $this->expectException(PriceCreateException::class);

        $this->factory()->createPrice(gross: '10.00', currencyKey: '');
    }

    public function testCreatePriceMethodExceptionHasNoData()
    {
        try {
            $this->factory()->createPrice(gross: '10,00');
            $this->fail('No exception thrown');
        } catch (PriceCreateException $e) {
            // only from the array, the parameters are in the code:
            $this->assertSame([], $e->data());
            $this->assertInstanceOf(InvalidArgumentException::class, $e->getPrevious());
        }
    }

    public function testCreatePriceFromArrayMethod()
    {
        $price = $this->factory()->createPriceFromArray(price: [
            'net' => '10.00',
            'gross' => '10.81',
            'tax' => ['id' => 1, 'rate' => '8.1', 'name' => 'Standard'],
            'type' => 'break',
            'currency_key' => 'EUR',
            'country_key' => 'CH',
            'role_key' => 'business',
            'quantity' => 10,
            'from' => '2026-01-01T00:00:00+01:00',
            'to' => '2026-12-31T23:59:59+01:00',
            'active' => false,
            'priority' => 5,
            'meta' => ['label' => 'Spring sale'],
            'exchange_rate' => ['from' => 'CHF', 'to' => 'EUR', 'rate' => '0.95'],
            'unit' => ['size' => '250', 'per' => '100', 'label' => 'g'],
        ]);

        $this->assertInstanceOf(PriceInterface::class, $price);
        $this->assertSame('10.00', $price->net()->value());
        $this->assertSame('10.81', $price->gross()->value());
        $this->assertInstanceOf(Tax::class, $price->tax());
        $this->assertSame('Standard', $price->tax()->name());
        $this->assertSame('break', $price->type());
        $this->assertSame('EUR', $price->currencyKey());
        $this->assertSame('CH', $price->countryKey());
        $this->assertSame('business', $price->roleKey());
        $this->assertSame(10, $price->quantity());
        $this->assertSame('2026-01-01T00:00:00+01:00', $price->from()->format('c'));
        $this->assertSame('2026-12-31T23:59:59+01:00', $price->to()->format('c'));
        $this->assertFalse($price->active());
        $this->assertSame(5, $price->priority());
        $this->assertSame(['label' => 'Spring sale'], $price->meta());
        $this->assertSame('0.95', $price->exchangeRate()->rate()->value());
        $this->assertSame('g', $price->unit()->label());
    }

    public function testCreatePriceFromArrayMethodWithEmptyArray()
    {
        $price = $this->factory()->createPriceFromArray(price: []);

        $this->assertSame('0', $price->gross()->value());
        $this->assertSame('regular', $price->type());
        $this->assertSame('CHF', $price->currencyKey());
        $this->assertSame(1, $price->quantity());
        $this->assertTrue($price->active());
        $this->assertSame(0, $price->priority());
    }

    public function testCreatePriceFromArrayMethodRestoresToArray()
    {
        $factory = $this->factory();
        $price = $factory->createPrice(
            gross: '10.81',
            tax: $this->tax(),
            percentage: '20',
            type: 'break',
            countryKey: 'CH',
            quantity: 10,
            from: '2026-01-01T00:00:00+01:00',
            meta: ['label' => 'Spring sale'],
            exchangeRate: new ExchangeRate(from: 'EUR', to: 'CHF', rate: new Number('1.05'), date: new DateTimeImmutable('2026-01-01T00:00:00+01:00')),
            unit: new PriceUnit(size: new Number('250'), per: new Number('100'), label: 'g'),
        );

        // e.g. stored as JSON in an order:
        $array = json_decode(json_encode($price->toArray()), true);

        $this->assertSame($price->toArray(), $factory->createPriceFromArray(price: $array)->toArray());
    }

    public function testCreatePriceFromArrayMethodResolvesTaxId()
    {
        $factory = $this->factory()->withTaxes(taxes: new Taxes($this->tax()));

        $price = $factory->createPriceFromArray(price: ['gross' => '10.81', 'tax_id' => 1]);

        $this->assertSame($this->tax()->identity(), $price->tax()->identity());
    }

    public function testCreatePriceFromArrayMethodResolvesStoredStringTaxId()
    {
        // e.g. from a varchar column, '1' and 1 are the same id:
        $factory = $this->factory()->withTaxes(taxes: new Taxes($this->tax()));

        $price = $factory->createPriceFromArray(price: ['gross' => '10.81', 'tax_id' => '1']);

        $this->assertSame($this->tax()->identity(), $price->tax()->identity());
    }

    public function testCreatePriceFromArrayMethodPrefersTaxSnapshot()
    {
        // the rate at the time of the order, not the current one:
        $factory = $this->factory()->withTaxes(taxes: new Taxes(new Tax(id: 1, rate: new Number('8.1'))));

        $price = $factory->createPriceFromArray(price: ['gross' => '10.77', 'tax_id' => 1, 'tax' => ['rate' => '7.7']]);

        $this->assertSame('7.7', $price->tax()->rate()->value());
        // a snapshot without an id uses the tax_id:
        $this->assertSame(1, $price->tax()->id());
    }

    public function testCreatePriceFromArrayMethodWithCombinedTaxSnapshot()
    {
        $price = $this->factory()->createPriceFromArray(price: [
            'gross' => '10.00',
            'tax' => ['type' => 'combined', 'id' => 'ch-zh', 'taxes' => [['id' => 1, 'rate' => '8.1'], ['id' => 2, 'rate' => '1.0']]],
        ]);

        $this->assertInstanceOf(CombinedTax::class, $price->tax());
    }

    public function testCreatePriceFromArrayMethodWithZeroTaxIdHasNoTax()
    {
        $price = $this->factory()->createPriceFromArray(price: ['gross' => '10.00', 'tax_id' => 0, 'tax' => ['rate' => '8.1']]);

        $this->assertInstanceOf(NullTax::class, $price->tax());
    }

    public function testCreatePriceFromArrayMethodWithStoredStrings()
    {
        // e.g. from a form or a database row:
        $price = $this->factory()->createPriceFromArray(price: [
            'gross' => ' 10.00 ',
            'quantity' => '10',
            'priority' => '-5',
            'active' => '0',
            'country_key' => '',
        ]);

        $this->assertSame('10.00', $price->gross()->value());
        $this->assertSame(10, $price->quantity());
        $this->assertSame(-5, $price->priority());
        $this->assertFalse($price->active());
        // an empty string is not set:
        $this->assertNull($price->countryKey());
    }

    public function testCreatePriceFromArrayMethodWithBooleanValues()
    {
        $factory = $this->factory();

        $this->assertTrue($factory->createPriceFromArray(price: ['active' => true])->active());
        $this->assertTrue($factory->createPriceFromArray(price: ['active' => 1])->active());
        $this->assertTrue($factory->createPriceFromArray(price: ['active' => '1'])->active());
        $this->assertFalse($factory->createPriceFromArray(price: ['active' => 0])->active());
    }

    public function testCreatePriceFromArrayMethodWithFloat()
    {
        // e.g. from JSON:
        $price = $this->factory()->createPriceFromArray(price: ['gross' => 10.5]);

        $this->assertSame('10.5', $price->gross()->value());
    }

    public function testCreatePriceFromArrayMethodWithObjects()
    {
        $exchangeRate = new ExchangeRate(from: 'CHF', to: 'EUR', rate: new Number('0.95'));
        $unit = new PriceUnit(size: new Number('250'), per: new Number('100'), label: 'g');

        $price = $this->factory()->createPriceFromArray(price: [
            'gross' => new Number('10.00'),
            'currency_key' => 'EUR',
            'exchange_rate' => $exchangeRate,
            'unit' => $unit,
        ]);

        $this->assertSame($exchangeRate, $price->exchangeRate());
        $this->assertSame($unit, $price->unit());
    }

    public function testCreatePriceFromArrayMethodWithDateObjects()
    {
        $from = new DateTimeImmutable('2026-01-01T00:00:00+01:00');

        $price = $this->factory()->createPriceFromArray(price: ['from' => $from, 'to' => new DateTime('2026-12-31')]);

        $this->assertSame('2026-01-01T00:00:00+01:00', $price->from()->format('c'));
        $this->assertSame('2026-12-31', $price->to()->format('Y-m-d'));
    }

    public function testCreatePriceFromArrayMethodWithEmptyValuesNotSet()
    {
        $price = $this->factory()->createPriceFromArray(price: [
            'gross' => '10.00',
            'currency_key' => '',
            'type' => null,
            'tax_id' => '',
            'tax' => null,
            'meta' => '',
            'exchange_rate' => null,
            'unit' => '',
            'from' => '',
        ]);

        $this->assertSame('CHF', $price->currencyKey());
        $this->assertSame('regular', $price->type());
        $this->assertInstanceOf(NullTax::class, $price->tax());
        $this->assertSame([], $price->meta());
        $this->assertNull($price->exchangeRate());
        $this->assertNull($price->unit());
        $this->assertNull($price->from());
    }

    public function testCreatePriceFromArrayMethodThrowsPriceCreateExceptionIfWrongType()
    {
        $invalidValues = [
            // not silently the default currency:
            'currency_key' => 5,
            'type' => 5,
            'country_key' => ['CH'],
            'role_key' => true,
            'tax_id' => 1.5,
            'tax' => '8.1',
            'meta' => 'not an array',
            'exchange_rate' => 'not an array',
            'unit' => 5,
            'from' => 20260101,
            'to' => ['2026-12-31'],
        ];

        foreach ($invalidValues as $key => $value) {
            $data = ['gross' => '10.00', $key => $value];

            try {
                $this->factory()->createPriceFromArray(price: $data);
                $this->fail(sprintf('No exception thrown for [%s]', $key));
            } catch (PriceCreateException $e) {
                $this->assertSame($data, $e->data());
                $this->assertStringContainsString('['.$key.']', $e->getMessage());
            }
        }
    }

    public function testCreatePriceFromArrayMethodThrowsPriceCreateExceptionWithData()
    {
        $data = ['gross' => ['10.00']];

        try {
            $this->factory()->createPriceFromArray(price: $data);
            $this->fail('No exception thrown');
        } catch (PriceCreateException $e) {
            // e.g. to log which stored data is invalid:
            $this->assertSame($data, $e->data());
        }
    }

    public function testCreatePriceFromArrayMethodThrowsPriceCreateExceptionIfInvalidNumber()
    {
        $this->expectException(PriceCreateException::class);

        $this->factory()->createPriceFromArray(price: ['gross' => '10,00']);
    }

    public function testCreatePriceFromArrayMethodThrowsPriceCreateExceptionIfInvalidInteger()
    {
        $this->expectException(PriceCreateException::class);
        $this->expectExceptionMessage('Invalid integer value for [quantity]');

        $this->factory()->createPriceFromArray(price: ['quantity' => '1.5']);
    }

    public function testCreatePriceFromArrayMethodThrowsPriceCreateExceptionIfInvalidBoolean()
    {
        $this->expectException(PriceCreateException::class);
        $this->expectExceptionMessage('Invalid boolean value for [active]');

        $this->factory()->createPriceFromArray(price: ['active' => 'yes']);
    }

    public function testCreatePriceFromArrayMethodThrowsPriceCreateExceptionIfInvalidDate()
    {
        $this->expectException(PriceCreateException::class);

        $this->factory()->createPriceFromArray(price: ['from' => 'not a date']);
    }

    public function testCreatePriceFromArrayMethodThrowsPriceCreateExceptionIfInvalidTax()
    {
        $this->expectException(PriceCreateException::class);

        $this->factory()->createPriceFromArray(price: ['gross' => '10.00', 'tax' => ['id' => 1, 'type' => 'unknown']]);
    }

    public function testCreatePriceFromArrayMethodThrowsPriceCreateExceptionIfInvalidExchangeRate()
    {
        $this->expectException(PriceCreateException::class);

        $this->factory()->createPriceFromArray(price: ['currency_key' => 'EUR', 'exchange_rate' => ['from' => 'CHF']]);
    }

    public function testCreatePriceFromArrayMethodThrowsPriceCreateExceptionIfInvalidUnit()
    {
        $this->expectException(PriceCreateException::class);

        $this->factory()->createPriceFromArray(price: ['unit' => ['size' => [250]]]);
    }

    private function factory(): PriceFactory
    {
        return new PriceFactory(defaultCurrencyKey: 'CHF');
    }

    private function tax(): Tax
    {
        return new Tax(id: 1, rate: new Number('8.1'), name: 'Standard');
    }
}