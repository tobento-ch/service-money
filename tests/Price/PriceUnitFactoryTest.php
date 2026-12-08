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
use Tobento\Service\Money\Exception\PriceUnitCreateException;
use Tobento\Service\Money\Number\Number;
use Tobento\Service\Money\Price\PriceUnit;
use Tobento\Service\Money\Price\PriceUnitFactory;
use Tobento\Service\Money\Price\PriceUnitFactoryInterface;
use Tobento\Service\Money\Price\PriceUnitInterface;

class PriceUnitFactoryTest extends TestCase
{
    public function testThatImplementsInterfaces()
    {
        $this->assertInstanceOf(PriceUnitFactoryInterface::class, new PriceUnitFactory());
    }

    public function testCreatePriceUnitMethod()
    {
        $unit = new PriceUnitFactory()->createPriceUnit(size: '250', per: '100', label: 'g');

        $this->assertInstanceOf(PriceUnitInterface::class, $unit);
        $this->assertSame(['size' => '250', 'per' => '100', 'label' => 'g'], $unit->toArray());
    }

    public function testCreatePriceUnitMethodDefaultValues()
    {
        $unit = new PriceUnitFactory()->createPriceUnit(size: 168);

        $this->assertSame('1', $unit->per()->value());
        $this->assertSame('', $unit->label());
    }

    public function testCreatePriceUnitMethodWithNumbers()
    {
        $size = new Number('250');
        $unit = new PriceUnitFactory()->createPriceUnit(size: $size, per: 100);

        $this->assertSame($size, $unit->size());
        $this->assertSame('100', $unit->per()->value());
    }

    public function testCreatePriceUnitMethodThrowsPriceUnitCreateExceptionIfInvalidNumber()
    {
        $this->expectException(PriceUnitCreateException::class);

        new PriceUnitFactory()->createPriceUnit(size: '250 g');
    }

    public function testCreatePriceUnitMethodThrowsPriceUnitCreateExceptionIfNotPositive()
    {
        $this->expectException(PriceUnitCreateException::class);
        $this->expectExceptionMessage('Price unit per [0] must be greater than zero');

        new PriceUnitFactory()->createPriceUnit(size: '250', per: 0);
    }

    public function testCreatePriceUnitMethodExceptionHasNoData()
    {
        try {
            new PriceUnitFactory()->createPriceUnit(size: 0);
            $this->fail('No exception thrown');
        } catch (PriceUnitCreateException $e) {
            // only from the array, the parameters are in the code:
            $this->assertSame([], $e->data());
        }
    }

    public function testCreatePriceUnitFromArrayMethod()
    {
        $unit = new PriceUnitFactory()->createPriceUnitFromArray(unit: ['size' => '250', 'per' => '100', 'label' => 'g']);

        $this->assertInstanceOf(PriceUnitInterface::class, $unit);
        $this->assertSame(['size' => '250', 'per' => '100', 'label' => 'g'], $unit->toArray());
    }

    public function testCreatePriceUnitFromArrayMethodDefaultValues()
    {
        $factory = new PriceUnitFactory();

        $this->assertSame(['size' => '168', 'per' => '1', 'label' => ''], $factory->createPriceUnitFromArray(unit: ['size' => '168'])->toArray());
        // an empty per or a null label is not set:
        $this->assertSame(['size' => '168', 'per' => '1', 'label' => ''], $factory->createPriceUnitFromArray(unit: ['size' => '168', 'per' => ' ', 'label' => null])->toArray());
    }

    public function testCreatePriceUnitFromArrayMethodWithIntsAndNumbers()
    {
        $unit = new PriceUnitFactory()->createPriceUnitFromArray(unit: ['size' => 250, 'per' => new Number('100')]);

        $this->assertSame(['size' => '250', 'per' => '100', 'label' => ''], $unit->toArray());
    }

    public function testCreatePriceUnitFromArrayMethodRestoresToArray()
    {
        $unit = new PriceUnit(size: new Number('0.75'), per: new Number('1'), label: 'l');

        $array = json_decode(json_encode($unit), true);

        $this->assertTrue($unit->equals(new PriceUnitFactory()->createPriceUnitFromArray(unit: $array)));
    }

    public function testCreatePriceUnitFromArrayMethodThrowsPriceUnitCreateExceptionWithData()
    {
        $invalidUnits = [
            'missing size' => ['per' => '100'],
            'empty size' => ['size' => ''],
            'size array' => ['size' => ['250']],
            'size zero' => ['size' => '0'],
            'per invalid' => ['size' => '250', 'per' => 'abc'],
            'per bool' => ['size' => '250', 'per' => true],
            'label int' => ['size' => '250', 'label' => 5],
        ];

        foreach ($invalidUnits as $name => $data) {
            try {
                new PriceUnitFactory()->createPriceUnitFromArray(unit: $data);
                $this->fail(sprintf('No exception thrown for [%s]', $name));
            } catch (PriceUnitCreateException $e) {
                // e.g. to log which stored data is invalid:
                $this->assertSame($data, $e->data(), $name);
            }
        }
    }
}