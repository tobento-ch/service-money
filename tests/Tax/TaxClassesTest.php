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
use Tobento\Service\Money\Tax\TaxClass;
use Tobento\Service\Money\Tax\TaxClasses;
use Tobento\Service\Money\Tax\TaxClassesInterface;
use Tobento\Service\Money\Tax\TaxClassInterface;
use Countable;
use IteratorAggregate;
use JsonSerializable;

class TaxClassesTest extends TestCase
{
    public function testThatImplementsInterfaces()
    {
        $classes = new TaxClasses();

        $this->assertInstanceOf(TaxClassesInterface::class, $classes);
        $this->assertInstanceOf(IteratorAggregate::class, $classes);
        $this->assertInstanceOf(Countable::class, $classes);
        $this->assertInstanceOf(JsonSerializable::class, $classes);
    }

    public function testConstructorIndexesById()
    {
        $normal = new TaxClass(id: 1, key: 'normal');
        $reduced = new TaxClass(id: 'reduced', key: 'reduced');

        $this->assertSame([1 => $normal, 'reduced' => $reduced], new TaxClasses($normal, $reduced)->all());
    }

    public function testConstructorReplacesClassWithSameId()
    {
        $replacing = new TaxClass(id: '1', key: 'new');

        // '1' and 1 are the same id:
        $this->assertSame([1 => $replacing], new TaxClasses(new TaxClass(id: 1, key: 'old'), $replacing)->all());
    }

    public function testWithClassesMethod()
    {
        $classes = new TaxClasses(new TaxClass(id: 1));
        $reduced = new TaxClass(id: 2);

        $newClasses = $classes->withClasses($reduced);

        $this->assertNotSame($classes, $newClasses);
        $this->assertSame([1], array_keys($classes->all()));
        $this->assertSame([2 => $reduced], $newClasses->all());
    }

    public function testWithAddedClassMethod()
    {
        $normal = new TaxClass(id: 1);
        $reduced = new TaxClass(id: 2);
        $classes = new TaxClasses($normal);

        $newClasses = $classes->withAddedClass($reduced);

        $this->assertNotSame($classes, $newClasses);
        $this->assertSame(1, $classes->count());
        $this->assertSame([1 => $normal, 2 => $reduced], $newClasses->all());
    }

    public function testWithAddedClassMethodReplacesClassWithSameId()
    {
        $replacing = new TaxClass(id: 1, key: 'new');

        $this->assertSame([1 => $replacing], new TaxClasses(new TaxClass(id: 1, key: 'old'))->withAddedClass($replacing)->all());
    }

    public function testWithoutClassMethod()
    {
        $classes = new TaxClasses(new TaxClass(id: 1), new TaxClass(id: 2), new TaxClass(id: 3));
        $newClasses = $classes->withoutClass(1, '3');

        $this->assertNotSame($classes, $newClasses);
        $this->assertSame(3, $classes->count());
        $this->assertSame([2], array_keys($newClasses->all()));
        $this->assertSame(1, $newClasses->withoutClass(99)->count());
    }

    public function testHasMethod()
    {
        $classes = new TaxClasses(new TaxClass(id: 1), new TaxClass(id: 'reduced'));

        $this->assertTrue($classes->has(1));
        // e.g. an id from a database column:
        $this->assertTrue($classes->has('1'));
        $this->assertTrue($classes->has('reduced'));
        $this->assertFalse($classes->has(2));
        $this->assertFalse($classes->has('Reduced'));
    }

    public function testGetMethod()
    {
        $normal = new TaxClass(id: 1);
        $classes = new TaxClasses($normal);

        $this->assertInstanceOf(TaxClassInterface::class, $classes->get(1));
        $this->assertSame($normal, $classes->get(1));
        $this->assertSame($normal, $classes->get('1'));
        $this->assertNull($classes->get(2));
    }

    public function testActiveMethod()
    {
        $active = new TaxClass(id: 1);
        $inactive = new TaxClass(id: 2, active: false);
        $classes = new TaxClasses($active, $inactive);

        $this->assertNotSame($classes, $classes->active());
        $this->assertSame([1 => $active], $classes->active()->all());
        $this->assertSame([2 => $inactive], $classes->active(active: false)->all());
        $this->assertSame(2, $classes->count());
    }

    public function testSortByPriorityMethod()
    {
        $low = new TaxClass(id: 1, priority: 1);
        $high = new TaxClass(id: 2, priority: 10);
        $middle = new TaxClass(id: 3, priority: 5);
        $classes = new TaxClasses($low, $high, $middle);

        // keyed by id, highest first:
        $this->assertSame([2, 3, 1], array_keys($classes->sortByPriority()->all()));
        $this->assertSame([1, 3, 2], array_keys($classes->sortByPriority(ascending: true)->all()));
        $this->assertSame([1, 2, 3], array_keys($classes->all()));
    }

    public function testFilterMethod()
    {
        $classes = new TaxClasses(new TaxClass(id: 1, key: 'normal'), new TaxClass(id: 2, key: 'reduced'));

        $newClasses = $classes->filter(fn (TaxClassInterface $class): bool => $class->key() === 'reduced');

        $this->assertNotSame($classes, $newClasses);
        $this->assertSame([2], array_keys($newClasses->all()));
    }

    public function testSortMethod()
    {
        $classes = new TaxClasses(new TaxClass(id: 1, name: 'Normal'), new TaxClass(id: 2, name: 'Accommodation'));

        $newClasses = $classes->sort(fn (TaxClassInterface $a, TaxClassInterface $b): int => $a->name() <=> $b->name());

        $this->assertNotSame($classes, $newClasses);
        $this->assertSame([2, 1], array_keys($newClasses->all()));
    }

    public function testToArrayMethod()
    {
        $normal = new TaxClass(id: 1, key: 'normal');

        $this->assertSame([1 => $normal->toArray()], new TaxClasses($normal)->toArray());
        $this->assertSame([], new TaxClasses()->toArray());
    }

    public function testJsonSerializeMethod()
    {
        $classes = new TaxClasses(new TaxClass(id: 1, key: 'normal'));

        $this->assertSame($classes->toArray(), $classes->jsonSerialize());
        $this->assertSame(json_encode($classes->toArray()), json_encode($classes));
    }

    public function testCountMethod()
    {
        $this->assertSame(2, new TaxClasses(new TaxClass(id: 1), new TaxClass(id: 2))->count());
        $this->assertSame(0, count(new TaxClasses()));
    }

    public function testGetIteratorMethod()
    {
        $normal = new TaxClass(id: 1);
        $iterated = [];

        foreach (new TaxClasses($normal) as $id => $class) {
            $iterated[$id] = $class;
        }

        $this->assertSame([1 => $normal], $iterated);
    }
}