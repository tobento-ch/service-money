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
use Tobento\Service\Money\Exception\TaxRateCreateException;
use Tobento\Service\Money\Number\Number;
use Tobento\Service\Money\Tax\TaxRate;
use Tobento\Service\Money\Tax\TaxRateFactory;
use Tobento\Service\Money\Tax\TaxRateFactoryInterface;
use Tobento\Service\Money\Tax\TaxRateInterface;
use Tobento\Service\Money\Tax\TaxRatesFactory;
use Tobento\Service\Money\Tax\TaxRatesFactoryInterface;
use Tobento\Service\Money\Tax\TaxRatesInterface;

class TaxRatesFactoryTest extends TestCase
{
    public function testThatImplementsInterfaces()
    {
        $this->assertInstanceOf(TaxRatesFactoryInterface::class, new TaxRatesFactory());
    }

    public function testCreateTaxRatesMethod()
    {
        $standard = new TaxRate(classId: 1, rate: new Number('8.1'));
        $reduced = new TaxRate(classId: 2, rate: new Number('2.6'));

        $rates = new TaxRatesFactory()->createTaxRates($standard, $reduced);

        $this->assertInstanceOf(TaxRatesInterface::class, $rates);
        $this->assertSame([$standard, $reduced], $rates->all());
        $this->assertSame(0, new TaxRatesFactory()->createTaxRates()->count());
    }

    public function testCreateTaxRatesFromArrayMethod()
    {
        $rates = new TaxRatesFactory()->createTaxRatesFromArray(rates: [
            ['class_id' => 1, 'rate' => '8.1', 'country_key' => 'CH'],
            ['class_id' => 2, 'rate' => '2.6', 'country_key' => 'CH', 'active' => '0'],
        ]);

        $this->assertInstanceOf(TaxRatesInterface::class, $rates);
        $this->assertSame(2, $rates->count());
        $this->assertSame(1, $rates->all()[0]->classId());
        $this->assertSame('8.1', $rates->all()[0]->rate()->value());
        $this->assertSame(2, $rates->all()[1]->classId());
        $this->assertFalse($rates->all()[1]->active());
        $this->assertSame(0, new TaxRatesFactory()->createTaxRatesFromArray(rates: [])->count());
    }

    public function testCreateTaxRatesFromArrayMethodWithStoredStringClassIds()
    {
        // e.g. from a database, keyed by the row id:
        $rates = new TaxRatesFactory()->createTaxRatesFromArray(rates: [
            5 => ['class_id' => '1', 'rate' => '8.1', 'country_key' => 'CH'],
            9 => ['class_id' => '1', 'rate' => '19', 'country_key' => 'DE'],
        ]);

        // a list, the keys are not kept:
        $this->assertSame([0, 1], array_keys($rates->all()));
        // '1' and 1 are the same class:
        $this->assertSame(2, $rates->filterClass(1)->count());
    }

    public function testCreateTaxRatesFromArrayMethodRestoresToArray()
    {
        $rates = new TaxRatesFactory()->createTaxRates(
            new TaxRate(classId: 1, rate: new Number('5'), countryKey: 'CA', key: 'gst'),
            new TaxRate(classId: 1, rate: new Number('7'), countryKey: 'CA', stateKey: 'BC', priority: 2, key: 'pst', stack: true, compound: true),
        );

        // e.g. stored as JSON:
        $array = json_decode(json_encode($rates), true);

        $this->assertSame($rates->toArray(), new TaxRatesFactory()->createTaxRatesFromArray(rates: $array)->toArray());
    }

    public function testCreateTaxRatesFromArrayMethodUsesTheTaxRateFactory()
    {
        $taxRateFactory = new class () extends TaxRateFactory {
            public function createTaxRateFromArray(array $rate): TaxRateInterface
            {
                return parent::createTaxRateFromArray([...$rate, 'name' => 'Created']);
            }
        };

        $rates = new TaxRatesFactory(taxRateFactory: $taxRateFactory)->createTaxRatesFromArray(rates: [['class_id' => 1, 'rate' => '8.1']]);

        $this->assertInstanceOf(TaxRateFactoryInterface::class, $taxRateFactory);
        $this->assertSame('Created', $rates->all()[0]->name());
    }

    public function testCreateTaxRatesFromArrayMethodThrowsTaxRateCreateExceptionIfEntryIsNotArray()
    {
        // not silently skipped, the prices of a missing rate would have no tax:
        foreach (['reduced' => 'invalid', 'empty' => null, 3 => 10] as $key => $entry) {
            try {
                new TaxRatesFactory()->createTaxRatesFromArray(rates: ['standard' => ['class_id' => 1, 'rate' => '8.1'], $key => $entry]);
                $this->fail(sprintf('No exception thrown for [%s]', $key));
            } catch (TaxRateCreateException $e) {
                $this->assertSame([$key => $entry], $e->data());
                $this->assertSame(sprintf('Invalid tax rate at [%s], an array expected', $key), $e->getMessage());
            }
        }
    }

    public function testCreateTaxRatesFromArrayMethodThrowsTaxRateCreateExceptionWithFailingEntry()
    {
        $entry = ['class_id' => 1];

        try {
            new TaxRatesFactory()->createTaxRatesFromArray(rates: [['class_id' => 1, 'rate' => '8.1'], $entry]);
            $this->fail('No exception thrown');
        } catch (TaxRateCreateException $e) {
            $this->assertSame($entry, $e->data());
            $this->assertSame('Tax rate requires a rate', $e->getMessage());
        }
    }
}