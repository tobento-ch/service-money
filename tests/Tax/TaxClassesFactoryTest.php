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
use Tobento\Service\Money\Exception\TaxClassCreateException;
use Tobento\Service\Money\Tax\TaxClass;
use Tobento\Service\Money\Tax\TaxClassesFactory;
use Tobento\Service\Money\Tax\TaxClassesFactoryInterface;
use Tobento\Service\Money\Tax\TaxClassesInterface;
use Tobento\Service\Money\Tax\TaxClassFactory;
use Tobento\Service\Money\Tax\TaxClassFactoryInterface;
use Tobento\Service\Money\Tax\TaxClassInterface;

class TaxClassesFactoryTest extends TestCase
{
    public function testThatImplementsInterfaces()
    {
        $this->assertInstanceOf(TaxClassesFactoryInterface::class, new TaxClassesFactory());
    }

    public function testCreateTaxClassesMethod()
    {
        $normal = new TaxClass(id: 1);

        $classes = new TaxClassesFactory()->createTaxClasses($normal);

        $this->assertInstanceOf(TaxClassesInterface::class, $classes);
        $this->assertSame([1 => $normal], $classes->all());
        $this->assertSame(0, new TaxClassesFactory()->createTaxClasses()->count());
    }

    public function testCreateTaxClassesFromArrayMethod()
    {
        $classes = new TaxClassesFactory()->createTaxClassesFromArray(classes: [
            ['id' => 1, 'key' => 'normal', 'name' => 'Normal'],
            ['id' => 2, 'key' => 'reduced', 'active' => '0'],
        ]);

        $this->assertInstanceOf(TaxClassesInterface::class, $classes);
        $this->assertSame([1, 2], array_keys($classes->all()));
        $this->assertSame('Normal', $classes->get(1)->name());
        $this->assertFalse($classes->get(2)->active());
        $this->assertSame(0, new TaxClassesFactory()->createTaxClassesFromArray(classes: [])->count());
    }

    public function testCreateTaxClassesFromArrayMethodWithStoredStringIds()
    {
        // ids from a database column, e.g. a varchar or a PDO string:
        $classes = new TaxClassesFactory()->createTaxClassesFromArray(classes: [
            ['id' => '1', 'key' => 'normal'],
            ['id' => '2', 'key' => 'reduced'],
        ]);

        $this->assertSame([1, 2], array_keys($classes->all()));
        $this->assertTrue($classes->has(1));
        $this->assertTrue($classes->has('2'));
        $this->assertSame('normal', $classes->get(1)->key());
        $this->assertSame('reduced', $classes->get('2')->key());
    }

    public function testCreateTaxClassesFromArrayMethodSameIdAsStringAndIntReplaces()
    {
        // '1' and 1 are the same id, the last one wins:
        $classes = new TaxClassesFactory()->createTaxClassesFromArray(classes: [
            ['id' => 1, 'key' => 'old'],
            ['id' => '1', 'key' => 'new'],
        ]);

        $this->assertSame(1, $classes->count());
        $this->assertSame('new', $classes->get(1)->key());
    }

    public function testCreateTaxClassesFromArrayMethodRestoresToArray()
    {
        $classes = new TaxClassesFactory()->createTaxClasses(new TaxClass(id: 1, key: 'normal'), new TaxClass(id: 'reduced', priority: 5));

        // keyed by id, as JSON an object:
        $array = json_decode(json_encode($classes), true);

        $this->assertSame($classes->toArray(), new TaxClassesFactory()->createTaxClassesFromArray(classes: $array)->toArray());
    }

    public function testCreateTaxClassesFromArrayMethodUsesTheTaxClassFactory()
    {
        $taxClassFactory = new class () extends TaxClassFactory {
            public function createTaxClassFromArray(array $class): TaxClassInterface
            {
                return parent::createTaxClassFromArray([...$class, 'name' => 'Created']);
            }
        };

        $classes = new TaxClassesFactory(taxClassFactory: $taxClassFactory)->createTaxClassesFromArray(classes: [['id' => 1]]);

        $this->assertInstanceOf(TaxClassFactoryInterface::class, $taxClassFactory);
        $this->assertSame('Created', $classes->get(1)->name());
    }

    public function testCreateTaxClassesFromArrayMethodThrowsTaxClassCreateExceptionIfEntryIsNotArray()
    {
        // not silently skipped, the prices of a missing class would have no tax:
        foreach (['reduced' => 'invalid', 'empty' => null, 3 => 10] as $key => $entry) {
            try {
                new TaxClassesFactory()->createTaxClassesFromArray(classes: ['normal' => ['id' => 1], $key => $entry]);
                $this->fail(sprintf('No exception thrown for [%s]', $key));
            } catch (TaxClassCreateException $e) {
                $this->assertSame([$key => $entry], $e->data());
                $this->assertSame(sprintf('Invalid tax class at [%s], an array expected', $key), $e->getMessage());
            }
        }
    }

    public function testCreateTaxClassesFromArrayMethodThrowsTaxClassCreateExceptionWithFailingEntry()
    {
        $entry = ['id' => 0];

        try {
            new TaxClassesFactory()->createTaxClassesFromArray(classes: [['id' => 1], $entry]);
            $this->fail('No exception thrown');
        } catch (TaxClassCreateException $e) {
            $this->assertSame($entry, $e->data());
        }
    }
}