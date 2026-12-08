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

namespace Tobento\Service\Money\Test\Tax;

use PHPUnit\Framework\TestCase;
use Tobento\Service\Money\Exception\InvalidArgumentException;
use Tobento\Service\Money\Number\Number;
use Tobento\Service\Money\Number\NumberInterface;
use Tobento\Service\Money\Tax\CombinedTax;
use Tobento\Service\Money\Tax\Tax;
use Tobento\Service\Money\Tax\TaxClass;
use Tobento\Service\Money\Tax\TaxClasses;
use Tobento\Service\Money\Tax\TaxFactory;
use Tobento\Service\Money\Tax\TaxInterface;
use Tobento\Service\Money\Tax\TaxLocation;
use Tobento\Service\Money\Tax\TaxRate;
use Tobento\Service\Money\Tax\TaxRates;
use Tobento\Service\Money\Tax\TaxRatesInterface;
use Tobento\Service\Money\Tax\TaxResolver;
use Tobento\Service\Money\Tax\TaxResolverInterface;

class TaxResolverTest extends TestCase
{
    public function testThatImplementsInterfaces()
    {
        $this->assertInstanceOf(TaxResolverInterface::class, new TaxResolver(rates: new TaxRates()));
    }

    public function testDefaultValues()
    {
        $resolver = new TaxResolver(rates: new TaxRates());

        $this->assertNull($resolver->fallbackLocation());
        $this->assertNull($resolver->classes());
    }

    public function testRatesMethod()
    {
        $rates = new TaxRates($this->rate());

        $this->assertSame($rates, new TaxResolver(rates: $rates)->rates());
    }

    public function testWithClassesMethod()
    {
        $resolver = new TaxResolver(rates: new TaxRates());
        $classes = new TaxClasses(new TaxClass(id: 1));

        $newResolver = $resolver->withClasses($classes);

        $this->assertNotSame($resolver, $newResolver);
        $this->assertNull($resolver->classes());
        $this->assertSame($classes, $newResolver->classes());
        $this->assertNull($newResolver->withClasses(null)->classes());
    }

    public function testClassesMethod()
    {
        $classes = new TaxClasses(new TaxClass(id: 1));

        $this->assertSame($classes, new TaxResolver(rates: new TaxRates(), classes: $classes)->classes());
    }

    public function testWithFallbackLocationMethod()
    {
        $resolver = new TaxResolver(rates: new TaxRates($this->rate(countryKey: 'CH')));

        $location = new TaxLocation(countryKey: 'CH');

        $newResolver = $resolver->withFallbackLocation($location);

        $this->assertNotSame($resolver, $newResolver);
        $this->assertNull($resolver->fallbackLocation());
        $this->assertSame($location, $newResolver->fallbackLocation());
        $this->assertSame(0, $resolver->resolve(new TaxLocation(countryKey: 'DE'))->count());
        $this->assertSame(1, $newResolver->resolve(new TaxLocation(countryKey: 'DE'))->count());
        $this->assertSame(0, $newResolver->withFallbackLocation(null)->resolve(new TaxLocation(countryKey: 'DE'))->count());
    }

    public function testFallbackLocationMethod()
    {
        $location = new TaxLocation(countryKey: 'CH');

        $this->assertSame($location, new TaxResolver(rates: new TaxRates(), fallbackLocation: $location)->fallbackLocation());
    }

    public function testResolveMethodUsesTheRatesMethod()
    {
        // e.g. rates loaded when needed:
        $resolver = new class (rates: new TaxRates()) extends TaxResolver {
            public function rates(): TaxRatesInterface
            {
                return new TaxRates(new TaxRate(classId: 1, rate: new Number('8.1')));
            }
        };

        $this->assertSame('8.1', $resolver->resolve(new TaxLocation())->get(1)->rate()->value());
    }

    public function testResolveMethodReturnsOneTaxPerClassIndexedByClassId()
    {
        $resolver = new TaxResolver(rates: new TaxRates(
            $this->rate(classId: 1, rate: '8.1', countryKey: 'CH', name: 'MWST 8.1%'),
            $this->rate(classId: 2, rate: '2.6', countryKey: 'CH', name: 'MWST 2.6%'),
            $this->rate(classId: 1, rate: '19', countryKey: 'DE'),
        ));

        $taxes = $resolver->resolve(new TaxLocation(countryKey: 'CH'));

        $this->assertSame([1, 2], array_keys($taxes->all()));
        $this->assertInstanceOf(Tax::class, $taxes->get(1));
        $this->assertSame(1, $taxes->get(1)->id());
        $this->assertSame('8.1', $taxes->get(1)->rate()->value());
        $this->assertSame('MWST 8.1%', $taxes->get(1)->name());
        $this->assertSame('2.6', $taxes->get(2)->rate()->value());
        $this->assertSame('19', $resolver->resolve(new TaxLocation(countryKey: 'DE'))->get(1)->rate()->value());
    }

    public function testResolveMethodWithoutMatchingRateMissesTheClass()
    {
        $resolver = new TaxResolver(rates: new TaxRates(
            $this->rate(classId: 1, countryKey: 'CH'),
            $this->rate(classId: 2, countryKey: 'DE'),
        ));

        // so prices of the class get a NullTax:
        $this->assertSame([1], array_keys($resolver->resolve(new TaxLocation(countryKey: 'CH'))->all()));
        $this->assertSame(0, $resolver->resolve(new TaxLocation(countryKey: 'US'))->count());
        $this->assertSame(0, $resolver->resolve(new TaxLocation())->count());
        $this->assertSame(0, new TaxResolver(rates: new TaxRates())->resolve(new TaxLocation(countryKey: 'CH'))->count());
    }

    public function testResolveMethodIgnoresInactiveRates()
    {
        $resolver = new TaxResolver(rates: new TaxRates(
            $this->rate(rate: '8.1', countryKey: 'CH'),
            $this->rate(rate: '7.7', countryKey: 'CH', priority: 5, active: false),
        ));

        $this->assertSame('8.1', $resolver->resolve(new TaxLocation(countryKey: 'CH'))->get(1)->rate()->value());
    }

    public function testResolveMethodHighestPriorityWins()
    {
        $resolver = new TaxResolver(rates: new TaxRates(
            $this->rate(rate: '19', countryKey: 'DE', postcode: '78266'),
            // e.g. an exception for a postcode, less specific but with a higher priority:
            $this->rate(rate: '0', countryKey: 'DE', priority: 1),
        ));

        $this->assertSame('0', $resolver->resolve(new TaxLocation(countryKey: 'DE', postcode: '78266'))->get(1)->rate()->value());
    }

    public function testResolveMethodMostSpecificWinsOnEqualPriority()
    {
        $resolver = new TaxResolver(rates: new TaxRates(
            $this->rate(rate: '5'),
            $this->rate(rate: '19', countryKey: 'DE'),
            $this->rate(rate: '0', countryKey: 'DE', postcode: '78266'),
            $this->rate(rate: '7', countryKey: 'DE', stateKey: 'BW'),
        ));

        $this->assertSame('0', $resolver->resolve(new TaxLocation(countryKey: 'DE', stateKey: 'BW', postcode: '78266'))->get(1)->rate()->value());
        $this->assertSame('7', $resolver->resolve(new TaxLocation(countryKey: 'DE', stateKey: 'BW', postcode: '79100'))->get(1)->rate()->value());
        $this->assertSame('19', $resolver->resolve(new TaxLocation(countryKey: 'DE', stateKey: 'BY'))->get(1)->rate()->value());
        $this->assertSame('5', $resolver->resolve(new TaxLocation(countryKey: 'FR'))->get(1)->rate()->value());
    }

    public function testResolveMethodFirstRateWinsOnEqualPriorityAndSpecificity()
    {
        $resolver = new TaxResolver(rates: new TaxRates(
            $this->rate(rate: '8.1', countryKey: 'CH'),
            $this->rate(rate: '7.7', countryKey: 'CH'),
        ));

        $this->assertSame('8.1', $resolver->resolve(new TaxLocation(countryKey: 'CH'))->get(1)->rate()->value());
    }

    public function testResolveMethodUsesFallbackLocationPerClass()
    {
        $resolver = new TaxResolver(
            rates: new TaxRates(
                $this->rate(classId: 1, rate: '8.1', countryKey: 'CH'),
                $this->rate(classId: 2, rate: '2.6', countryKey: 'CH'),
                $this->rate(classId: 1, rate: '19', countryKey: 'DE'),
            ),
            // e.g. the shop country:
            fallbackLocation: new TaxLocation(countryKey: 'CH'),
        );

        $taxes = $resolver->resolve(new TaxLocation(countryKey: 'DE'));

        // the class 1 has a rate for DE, the class 2 uses the fallback:
        $this->assertSame('19', $taxes->get(1)->rate()->value());
        $this->assertSame('2.6', $taxes->get(2)->rate()->value());
        $this->assertSame('8.1', $resolver->resolve(new TaxLocation())->get(1)->rate()->value());
    }

    public function testResolveMethodWithClassesUsesActiveAndKnownClassesOnly()
    {
        $resolver = new TaxResolver(
            rates: new TaxRates(
                $this->rate(classId: 1, rate: '8.1'),
                $this->rate(classId: 2, rate: '2.6'),
                $this->rate(classId: 3, rate: '3.8'),
            ),
            classes: new TaxClasses(new TaxClass(id: 1), new TaxClass(id: 2, active: false)),
        );

        // the class 2 is inactive, the class 3 unknown:
        $this->assertSame([1], array_keys($resolver->resolve(new TaxLocation())->all()));
    }

    public function testResolveMethodWithClassesNamesRatesWithoutName()
    {
        $resolver = new TaxResolver(
            rates: new TaxRates(
                $this->rate(classId: 1, rate: '8.1'),
                $this->rate(classId: 2, rate: '2.6', name: 'MWST 2.6%'),
                $this->rate(classId: 3, rate: '3.8'),
            ),
            classes: new TaxClasses(new TaxClass(id: 1, name: 'Normal'), new TaxClass(id: 2, name: 'Reduced'), new TaxClass(id: 3)),
        );

        $taxes = $resolver->resolve(new TaxLocation());

        $this->assertSame('Normal', $taxes->get(1)->name());
        // the rate name wins:
        $this->assertSame('MWST 2.6%', $taxes->get(2)->name());
        $this->assertSame('', $taxes->get(3)->name());
    }

    public function testResolveMethodWithStringClassIds()
    {
        $resolver = new TaxResolver(
            rates: new TaxRates(
                // e.g. from a database as strings:
                $this->rate(classId: '1', rate: '8.1', countryKey: 'CH'),
                $this->rate(classId: 1, rate: '19', countryKey: 'DE'),
            ),
            classes: new TaxClasses(new TaxClass(id: 1, name: 'Normal')),
        );

        $taxes = $resolver->resolve(new TaxLocation(countryKey: 'CH'));

        // '1' and 1 are the same class:
        $this->assertSame('8.1', $taxes->get(1)->rate()->value());
        $this->assertSame('8.1', $taxes->get('1')->rate()->value());
        $this->assertSame('Normal', $taxes->get(1)->name());
        $this->assertSame(1, $taxes->count());
    }

    public function testResolveMethodStacksRates()
    {
        $resolver = new TaxResolver(rates: new TaxRates(
            $this->rate(rate: '5', countryKey: 'CA', name: 'GST 5%', key: 'gst'),
            // applies in addition to the GST in BC only:
            $this->rate(rate: '7', countryKey: 'CA', stateKey: 'BC', name: 'PST 7%', key: 'pst', stack: true),
        ));

        $tax = $resolver->resolve(new TaxLocation(countryKey: 'CA', stateKey: 'BC'))->get(1);

        $this->assertInstanceOf(CombinedTax::class, $tax);
        // the class id is the tax id, the tax_id of prices:
        $this->assertSame(1, $tax->id());
        $this->assertSame('12', $tax->rate()->value());
        $this->assertSame(['gst', 'pst'], array_keys($tax->taxes()->all()));
        $this->assertSame('GST 5%', $tax->taxes()->get('gst')->name());
        $this->assertSame('PST 7%', $tax->taxes()->get('pst')->name());
        $this->assertFalse($tax->isCompound($tax->taxes()->get('pst')));

        // without the stacked rate a single tax:
        $tax = $resolver->resolve(new TaxLocation(countryKey: 'CA', stateKey: 'AB'))->get(1);

        $this->assertInstanceOf(Tax::class, $tax);
        $this->assertSame('5', $tax->rate()->value());
    }

    public function testResolveMethodStacksCompoundRates()
    {
        $resolver = new TaxResolver(rates: new TaxRates(
            $this->rate(rate: '5', countryKey: 'CA', key: 'gst'),
            // tax on tax, on the net plus the GST:
            $this->rate(rate: '9.975', countryKey: 'CA', stateKey: 'QC', key: 'qst', stack: true, compound: true),
        ));

        $tax = $resolver->resolve(new TaxLocation(countryKey: 'CA', stateKey: 'QC'))->get(1);

        // 5 + 9.975 on 105:
        $this->assertSame('15.47375', $tax->rate()->value());
        $this->assertFalse($tax->isCompound($tax->taxes()->get('gst')));
        $this->assertTrue($tax->isCompound($tax->taxes()->get('qst')));
    }

    public function testResolveMethodStacksRatesByPriorityAfterTheWinner()
    {
        $resolver = new TaxResolver(rates: new TaxRates(
            $this->rate(rate: '2', key: 'local', stack: true, compound: true),
            $this->rate(rate: '7', key: 'state', stack: true, priority: 5),
            $this->rate(rate: '4', key: 'standard-low'),
            $this->rate(rate: '5', key: 'standard', priority: 1),
        ));

        $tax = $resolver->resolve(new TaxLocation())->get(1);

        // the winner first, then the stacked rates highest priority first, the order of compound:
        $this->assertSame(['standard', 'state', 'local'], array_keys($tax->taxes()->all()));
        // 5 + 7 + 2 on 112:
        $this->assertSame('14.24', $tax->rate()->value());
    }

    public function testResolveMethodStackedRatesWithoutWinner()
    {
        $resolver = new TaxResolver(rates: new TaxRates(
            $this->rate(rate: '5', countryKey: 'CA', key: 'gst'),
            $this->rate(rate: '6', countryKey: 'US', stateKey: 'WA', key: 'state', stack: true),
            $this->rate(rate: '3.6', countryKey: 'US', stateKey: 'WA', postcode: '98101', key: 'local', stack: true),
        ));

        // the stacked rates apply without a winning rate:
        $this->assertSame('6', $resolver->resolve(new TaxLocation(countryKey: 'US', stateKey: 'WA'))->get(1)->rate()->value());
        $this->assertSame('9.6', $resolver->resolve(new TaxLocation(countryKey: 'US', stateKey: 'WA', postcode: '98101'))->get(1)->rate()->value());
    }

    public function testResolveMethodCombinedTaxIdsWithoutKeys()
    {
        $resolver = new TaxResolver(rates: new TaxRates(
            $this->rate(classId: 'normal', rate: '5'),
            $this->rate(classId: 'normal', rate: '7', stack: true),
        ));

        $tax = $resolver->resolve(new TaxLocation())->get('normal');

        // the class id with the position:
        $this->assertSame(['normal.1', 'normal.2'], array_keys($tax->taxes()->all()));
    }

    public function testResolveMethodCombinedTaxWithClassNames()
    {
        $resolver = new TaxResolver(
            rates: new TaxRates(
                $this->rate(rate: '5', key: 'gst'),
                $this->rate(rate: '7', key: 'pst', name: 'PST 7%', stack: true),
            ),
            classes: new TaxClasses(new TaxClass(id: 1, name: 'Normal')),
        );

        $tax = $resolver->resolve(new TaxLocation())->get(1);

        $this->assertSame('Normal', $tax->taxes()->get('gst')->name());
        $this->assertSame('PST 7%', $tax->taxes()->get('pst')->name());
    }

    public function testResolveMethodThrowsInvalidArgumentExceptionIfStackedRatesHaveTheSameKey()
    {
        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('Tax rates of class [1] have the same key [pst]');

        // checked, as one of the taxes would be missing:
        new TaxResolver(rates: new TaxRates(
            $this->rate(rate: '5', key: 'pst'),
            $this->rate(rate: '7', key: 'pst', stack: true),
        ))->resolve(new TaxLocation());
    }

    public function testResolveMethodUsesTheTaxFactory()
    {
        $taxFactory = new class () extends TaxFactory {
            public function createTax(int|string $id, NumberInterface|string|int $rate, string $name = ''): TaxInterface
            {
                return parent::createTax(id: $id, rate: $rate, name: 'Created');
            }
        };

        $resolver = new TaxResolver(
            rates: new TaxRates(
                $this->rate(classId: 1, rate: '8.1', name: 'MWST 8.1%'),
                $this->rate(classId: 2, rate: '5', key: 'gst'),
                $this->rate(classId: 2, rate: '7', key: 'pst', stack: true),
            ),
            taxFactory: $taxFactory,
        );

        $taxes = $resolver->resolve(new TaxLocation());

        $this->assertSame('Created', $taxes->get(1)->name());
        $this->assertSame('Created', $taxes->get(2)->taxes()->get('gst')->name());
    }

    private function rate(int|string $classId = 1, string $rate = '8.1', mixed ...$parameters): TaxRate
    {
        return new TaxRate(...['classId' => $classId, 'rate' => new Number($rate), ...$parameters]);
    }
}