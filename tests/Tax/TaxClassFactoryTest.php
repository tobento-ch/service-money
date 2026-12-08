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
use Tobento\Service\Money\Tax\TaxClassFactory;
use Tobento\Service\Money\Tax\TaxClassFactoryInterface;
use Tobento\Service\Money\Tax\TaxClassInterface;

class TaxClassFactoryTest extends TestCase
{
    public function testThatImplementsInterfaces()
    {
        $this->assertInstanceOf(TaxClassFactoryInterface::class, new TaxClassFactory());
    }

    public function testCreateTaxClassMethod()
    {
        $taxClass = new TaxClassFactory()->createTaxClass(id: 1, key: 'normal', name: 'Normal', active: false, priority: 5);

        $this->assertInstanceOf(TaxClassInterface::class, $taxClass);
        $this->assertSame(['id' => 1, 'key' => 'normal', 'name' => 'Normal', 'active' => false, 'priority' => 5], $taxClass->toArray());
    }

    public function testCreateTaxClassMethodDefaultValues()
    {
        $this->assertSame(
            ['id' => 'normal', 'key' => '', 'name' => '', 'active' => true, 'priority' => 0],
            new TaxClassFactory()->createTaxClass(id: 'normal')->toArray()
        );
    }

    public function testCreateTaxClassMethodThrowsTaxClassCreateExceptionIfIdIsZero()
    {
        try {
            new TaxClassFactory()->createTaxClass(id: 0);
            $this->fail('No exception thrown');
        } catch (TaxClassCreateException $e) {
            $this->assertSame('Tax class id must not be empty or 0', $e->getMessage());
            // only from the array, the parameters are in the code:
            $this->assertSame([], $e->data());
        }
    }

    public function testCreateTaxClassFromArrayMethod()
    {
        $taxClass = new TaxClassFactory()->createTaxClassFromArray(class: [
            'id' => 1,
            'key' => 'normal',
            'name' => 'Normal',
            'active' => false,
            'priority' => 5,
        ]);

        $this->assertInstanceOf(TaxClassInterface::class, $taxClass);
        $this->assertSame(['id' => 1, 'key' => 'normal', 'name' => 'Normal', 'active' => false, 'priority' => 5], $taxClass->toArray());
    }

    public function testCreateTaxClassFromArrayMethodDefaultValues()
    {
        $this->assertSame(
            ['id' => 1, 'key' => '', 'name' => '', 'active' => true, 'priority' => 0],
            new TaxClassFactory()->createTaxClassFromArray(class: ['id' => 1, 'key' => null])->toArray()
        );
    }

    public function testCreateTaxClassFromArrayMethodRestoresToArray()
    {
        $taxClass = new TaxClass(id: 'reduced', key: 'reduced', name: 'Reduced', active: false, priority: 2);

        $array = json_decode(json_encode($taxClass), true);

        $this->assertSame($taxClass->toArray(), new TaxClassFactory()->createTaxClassFromArray(class: $array)->toArray());
    }

    public function testCreateTaxClassFromArrayMethodWithStoredStrings()
    {
        // e.g. a database row:
        $taxClass = new TaxClassFactory()->createTaxClassFromArray(class: ['id' => '1', 'active' => '0', 'priority' => '-5']);

        $this->assertFalse($taxClass->active());
        $this->assertSame(-5, $taxClass->priority());
    }

    public function testCreateTaxClassFromArrayMethodKeepsIdAsGiven()
    {
        $factory = new TaxClassFactory();

        // '1' and 1 are the same id where the ids are compared, e.g. as keys of the tax classes:
        $this->assertSame('1', $factory->createTaxClassFromArray(class: ['id' => '1'])->id());
        $this->assertSame(1, $factory->createTaxClassFromArray(class: ['id' => 1])->id());
        $this->assertSame('007', $factory->createTaxClassFromArray(class: ['id' => '007'])->id());
        $this->assertSame('normal', $factory->createTaxClassFromArray(class: ['id' => 'normal'])->id());
    }

    public function testCreateTaxClassFromArrayMethodWithBooleanValues()
    {
        $factory = new TaxClassFactory();

        $this->assertTrue($factory->createTaxClassFromArray(class: ['id' => 1, 'active' => 1])->active());
        $this->assertTrue($factory->createTaxClassFromArray(class: ['id' => 1, 'active' => '1'])->active());
        $this->assertFalse($factory->createTaxClassFromArray(class: ['id' => 1, 'active' => 0])->active());
        $this->assertFalse($factory->createTaxClassFromArray(class: ['id' => 1, 'active' => false])->active());
    }

    public function testCreateTaxClassFromArrayMethodThrowsTaxClassCreateExceptionWithData()
    {
        $invalidClasses = [
            'missing id' => ['key' => 'normal'],
            'id array' => ['id' => [1]],
            'id zero' => ['id' => 0],
            'id zero string' => ['id' => '0'],
            'id empty' => ['id' => ' '],
            'key int' => ['id' => 1, 'key' => 5],
            'name array' => ['id' => 1, 'name' => ['Normal']],
            'active invalid' => ['id' => 1, 'active' => 'yes'],
            'priority float string' => ['id' => 1, 'priority' => '1.5'],
            'priority array' => ['id' => 1, 'priority' => [1]],
        ];

        foreach ($invalidClasses as $name => $data) {
            try {
                new TaxClassFactory()->createTaxClassFromArray(class: $data);
                $this->fail(sprintf('No exception thrown for [%s]', $name));
            } catch (TaxClassCreateException $e) {
                // e.g. to log which stored data is invalid:
                $this->assertSame($data, $e->data(), $name);
            }
        }
    }
}