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
use Tobento\Service\Money\Number\Number;
use Tobento\Service\Money\Tax\TaxLocation;
use Tobento\Service\Money\Tax\TaxRate;
use Tobento\Service\Money\Tax\TaxRateInterface;
use Tobento\Service\Money\Tax\TaxRates;
use Tobento\Service\Money\Tax\TaxRatesInterface;
use Countable;
use IteratorAggregate;
use JsonSerializable;

class TaxRatesTest extends TestCase
{
    public function testThatImplementsInterfaces()
    {
        $rates = new TaxRates();

        $this->assertInstanceOf(TaxRatesInterface::class, $rates);
        $this->assertInstanceOf(IteratorAggregate::class, $rates);
        $this->assertInstanceOf(Countable::class, $rates);
        $this->assertInstanceOf(JsonSerializable::class, $rates);
    }

    public function testConstructorKeepsAllRatesInOrder()
    {
        $standard = $this->rate(key: 'standard');
        $reduced = $this->rate(key: 'reduced');

        // not indexed, several rates of a class are usual, e.g. per country:
        $this->assertSame([$standard, $reduced], new TaxRates($standard, $reduced)->all());
    }

    public function testWithRatesMethod()
    {
        $rates = new TaxRates($this->rate());
        $reduced = $this->rate(key: 'reduced');

        $newRates = $rates->withRates($reduced);

        $this->assertNotSame($rates, $newRates);
        $this->assertSame(1, $rates->count());
        // replaces all rates:
        $this->assertSame([$reduced], $newRates->all());
        $this->assertSame(0, $rates->withRates()->count());
    }

    public function testWithAddedRateMethod()
    {
        $standard = $this->rate(key: 'standard');
        $rates = new TaxRates($standard);
        $reduced = $this->rate(key: 'reduced');
        $special = $this->rate(key: 'special');

        $newRates = $rates->withAddedRate($reduced, $special);

        $this->assertNotSame($rates, $newRates);
        $this->assertSame([$standard], $rates->all());
        $this->assertSame([$standard, $reduced, $special], $newRates->all());
    }

    public function testWithoutRateMethod()
    {
        $standard = $this->rate(key: 'standard');
        $reduced = $this->rate(key: 'reduced');
        $special = $this->rate(key: 'special');
        $rates = new TaxRates($standard, $reduced, $special);

        $newRates = $rates->withoutRate($standard, $special);

        $this->assertNotSame($rates, $newRates);
        $this->assertSame(3, $rates->count());
        $this->assertSame([$reduced], $newRates->all());
    }

    public function testWithoutRateMethodRemovesTheSameInstancesOnly()
    {
        $standard = $this->rate(key: 'standard');
        $rates = new TaxRates($standard);

        // near miss: an equal rate, but another instance:
        $this->assertSame([$standard], $rates->withoutRate($this->rate(key: 'standard'))->all());
    }

    public function testFilterClassMethod()
    {
        $standard = $this->rate(classId: 1, key: 'standard');
        $reduced = $this->rate(classId: 2, key: 'reduced');
        $standardDe = $this->rate(classId: 1, key: 'standard-de', countryKey: 'DE');
        $rates = new TaxRates($standard, $reduced, $standardDe);

        $newRates = $rates->filterClass(1);

        $this->assertNotSame($rates, $newRates);
        $this->assertSame(3, $rates->count());
        $this->assertSame([$standard, $standardDe], $newRates->all());
        $this->assertSame(0, $rates->filterClass(3)->count());
    }

    public function testFilterClassMethodWithStringClassIds()
    {
        $standard = $this->rate(classId: 1, key: 'standard');
        // e.g. a class id from a database as string:
        $standardDe = $this->rate(classId: '1', key: 'standard-de', countryKey: 'DE');
        $rates = new TaxRates($standard, $standardDe, $this->rate(classId: 'reduced', key: 'reduced'));

        // '1' and 1 are the same class:
        $this->assertSame([$standard, $standardDe], $rates->filterClass(1)->all());
        $this->assertSame([$standard, $standardDe], $rates->filterClass('1')->all());
        // ids are compared exactly:
        $this->assertSame(0, $rates->filterClass('Reduced')->count());
        $this->assertSame(0, $rates->filterClass('01')->count());
    }

    public function testFilterLocationMethod()
    {
        $all = $this->rate(key: 'all');
        $ch = $this->rate(key: 'ch', countryKey: 'CH');
        $de = $this->rate(key: 'de', countryKey: 'DE');
        $inactive = $this->rate(key: 'inactive', countryKey: 'CH', active: false);
        $rates = new TaxRates($all, $ch, $de, $inactive);

        $newRates = $rates->filterLocation(new TaxLocation(countryKey: 'CH'));

        $this->assertNotSame($rates, $newRates);
        $this->assertSame(4, $rates->count());
        // inactive rates never match:
        $this->assertSame([$all, $ch], $newRates->all());
    }

    public function testFilterMethod()
    {
        $standard = $this->rate(key: 'standard');
        $stacked = $this->rate(key: 'stacked', stack: true);
        $rates = new TaxRates($standard, $stacked);

        $newRates = $rates->filter(fn (TaxRateInterface $rate): bool => $rate->stack());

        $this->assertNotSame($rates, $newRates);
        $this->assertSame(2, $rates->count());
        // reindexed:
        $this->assertSame([0 => $stacked], $newRates->all());
    }

    public function testSortByPriorityMethod()
    {
        $low = $this->rate(key: 'low', priority: -1);
        $normal = $this->rate(key: 'normal');
        $high = $this->rate(key: 'high', priority: 5);
        $rates = new TaxRates($normal, $low, $high);

        $newRates = $rates->sortByPriority();

        $this->assertNotSame($rates, $newRates);
        $this->assertSame([$normal, $low, $high], $rates->all());
        // highest first by default:
        $this->assertSame([$high, $normal, $low], $newRates->all());
        $this->assertSame([$low, $normal, $high], $rates->sortByPriority(ascending: true)->all());
    }

    public function testSortByPriorityMethodKeepsOrderOnEqualPriority()
    {
        $first = $this->rate(key: 'first');
        $second = $this->rate(key: 'second');
        $high = $this->rate(key: 'high', priority: 5);

        $rates = new TaxRates($first, $second, $high);

        $this->assertSame([$high, $first, $second], $rates->sortByPriority()->all());
        $this->assertSame([$first, $second, $high], $rates->sortByPriority(ascending: true)->all());
    }

    public function testToArrayMethod()
    {
        $standard = $this->rate(key: 'standard', countryKey: 'CH');
        $reduced = $this->rate(classId: 2, rate: '2.6', key: 'reduced');

        $this->assertSame([$standard->toArray(), $reduced->toArray()], new TaxRates($standard, $reduced)->toArray());
        $this->assertSame([], new TaxRates()->toArray());
    }

    public function testJsonSerializeMethod()
    {
        $rates = new TaxRates($this->rate(key: 'standard', countryKey: 'CH'));

        // a list, so a JSON array:
        $this->assertSame(
            '[{"class_id":1,"rate":"8.1","country_key":"CH","state_key":null,"postcode":null,"priority":0,"name":"","active":true,"key":"standard","stack":false,"compound":false}]',
            json_encode($rates)
        );
        $this->assertSame('[]', json_encode(new TaxRates()));
    }

    public function testAllMethod()
    {
        $standard = $this->rate();

        $this->assertSame([$standard], new TaxRates($standard)->all());
        $this->assertSame([], new TaxRates()->all());
    }

    public function testCountMethod()
    {
        $this->assertSame(2, new TaxRates($this->rate(), $this->rate())->count());
        $this->assertSame(0, new TaxRates()->count());
    }

    public function testGetIteratorMethod()
    {
        $standard = $this->rate(key: 'standard');
        $reduced = $this->rate(key: 'reduced');

        $this->assertSame([$standard, $reduced], iterator_to_array(new TaxRates($standard, $reduced)));
    }

    private function rate(int|string $classId = 1, string $rate = '8.1', mixed ...$parameters): TaxRate
    {
        return new TaxRate(...['classId' => $classId, 'rate' => new Number($rate), ...$parameters]);
    }
}