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
use Tobento\Service\Money\Tax\Tax;
use Tobento\Service\Money\Tax\TaxLocation;
use Tobento\Service\Money\Tax\TaxRate;
use Tobento\Service\Money\Tax\TaxRateInterface;
use JsonSerializable;

class TaxRateTest extends TestCase
{
    public function testThatImplementsInterfaces()
    {
        $rate = $this->rate();

        $this->assertInstanceOf(TaxRateInterface::class, $rate);
        $this->assertInstanceOf(JsonSerializable::class, $rate);
    }

    public function testDefaultValues()
    {
        $rate = new TaxRate(classId: 1, rate: new Number('8.1'));

        $this->assertNull($rate->countryKey());
        $this->assertNull($rate->stateKey());
        $this->assertNull($rate->postcode());
        $this->assertSame(0, $rate->priority());
        $this->assertSame('', $rate->name());
        $this->assertTrue($rate->active());
        $this->assertSame('', $rate->key());
        $this->assertFalse($rate->stack());
        $this->assertFalse($rate->compound());
    }

    public function testConstructorThrowsInvalidArgumentExceptionIfRateIsNegative()
    {
        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('Tax rate [-8.1] must not be negative');

        $this->rate(rate: '-8.1');
    }

    public function testConstructorAllowsZeroAndHighRates()
    {
        $this->assertSame('0', $this->rate(rate: '0')->rate()->value());
        $this->assertSame('150', $this->rate(rate: '150')->rate()->value());
    }

    public function testConstructorThrowsInvalidArgumentExceptionIfLocationKeyIsEmpty()
    {
        $messages = [
            'Tax rate country key must not be empty, null for all' => ['countryKey' => ''],
            'Tax rate state key must not be empty, null for all' => ['stateKey' => ' '],
            'Tax rate postcode must not be empty, null for all' => ['postcode' => ''],
        ];

        foreach ($messages as $message => $parameters) {
            try {
                // not silently matching no location, the prices would be without tax:
                $this->rate(...$parameters);
                $this->fail(sprintf('No exception thrown for [%s]', $message));
            } catch (InvalidArgumentException $e) {
                $this->assertSame($message, $e->getMessage());
            }
        }
    }

    public function testClassIdMethod()
    {
        $this->assertSame(1, $this->rate()->classId());
        // kept as given, '1' and 1 are the same class where the ids are compared:
        $this->assertSame('1', $this->rate(classId: '1')->classId());
    }

    public function testRateMethod()
    {
        $this->assertSame('8.1', $this->rate()->rate()->value());
    }

    public function testCountryKeyMethod()
    {
        $this->assertSame('CH', $this->rate(countryKey: 'CH')->countryKey());
    }

    public function testStateKeyMethod()
    {
        $this->assertSame('ZH', $this->rate(stateKey: 'ZH')->stateKey());
    }

    public function testPostcodeMethod()
    {
        $this->assertSame('8001, 80*, 8000-8999', $this->rate(postcode: '8001, 80*, 8000-8999')->postcode());
    }

    public function testPriorityMethod()
    {
        $this->assertSame(5, $this->rate(priority: 5)->priority());
        $this->assertSame(-1, $this->rate(priority: -1)->priority());
    }

    public function testNameMethod()
    {
        $this->assertSame('MWST 8.1%', $this->rate(name: 'MWST 8.1%')->name());
    }

    public function testKeyMethod()
    {
        $this->assertSame('gst', $this->rate(key: 'gst')->key());
    }

    public function testStackMethod()
    {
        $this->assertTrue($this->rate(stack: true)->stack());
        $this->assertFalse($this->rate(stack: false)->stack());
    }

    public function testCompoundMethod()
    {
        $this->assertTrue($this->rate(stack: true, compound: true)->compound());
        $this->assertFalse($this->rate(stack: true, compound: false)->compound());
    }

    public function testActiveMethod()
    {
        $this->assertTrue($this->rate(active: true)->active());
        $this->assertFalse($this->rate(active: false)->active());
    }

    public function testMatchesMethodWithoutLocationKeysMatchesAll()
    {
        $rate = $this->rate();

        $this->assertTrue($rate->matches(new TaxLocation()));
        $this->assertTrue($rate->matches(new TaxLocation(countryKey: 'CH', stateKey: 'ZH', postcode: '8001')));
    }

    public function testMatchesMethodReturnsFalseIfInactive()
    {
        $this->assertFalse($this->rate(active: false)->matches(new TaxLocation(countryKey: 'CH')));
    }

    public function testMatchesMethodWithCountryKey()
    {
        $rate = $this->rate(countryKey: 'CH');

        $this->assertTrue($rate->matches(new TaxLocation(countryKey: 'CH')));
        // case-insensitive and trimmed, e.g. from an address form:
        $this->assertTrue($rate->matches(new TaxLocation(countryKey: ' ch ')));
        $this->assertFalse($rate->matches(new TaxLocation(countryKey: 'DE')));
        // an unknown country does not match a rate of a country:
        $this->assertFalse($rate->matches(new TaxLocation()));
    }

    public function testMatchesMethodWithStateKey()
    {
        $rate = $this->rate(countryKey: 'CA', stateKey: 'BC');

        $this->assertTrue($rate->matches(new TaxLocation(countryKey: 'CA', stateKey: 'bc')));
        $this->assertFalse($rate->matches(new TaxLocation(countryKey: 'CA', stateKey: 'ON')));
        $this->assertFalse($rate->matches(new TaxLocation(countryKey: 'CA')));
        // near miss: the same state in another country:
        $this->assertFalse($rate->matches(new TaxLocation(countryKey: 'US', stateKey: 'BC')));
    }

    public function testMatchesMethodWithExactPostcode()
    {
        $rate = $this->rate(countryKey: 'GB', postcode: 'SW1A 1AA');

        // uppercased and without spaces:
        $this->assertTrue($rate->matches(new TaxLocation(countryKey: 'GB', postcode: 'sw1a1aa')));
        $this->assertFalse($rate->matches(new TaxLocation(countryKey: 'GB', postcode: 'SW1A 1AB')));
        // an unknown postcode does not match a rate of postcodes:
        $this->assertFalse($rate->matches(new TaxLocation(countryKey: 'GB')));
    }

    public function testMatchesMethodWithWildcardPostcode()
    {
        $rate = $this->rate(postcode: '80*');

        $this->assertTrue($rate->matches(new TaxLocation(postcode: '8001')));
        $this->assertTrue($rate->matches(new TaxLocation(postcode: '80')));
        // near miss:
        $this->assertFalse($rate->matches(new TaxLocation(postcode: '8100')));
        $this->assertTrue($this->rate(postcode: '*')->matches(new TaxLocation(postcode: '1234')));
    }

    public function testMatchesMethodWithPostcodeRange()
    {
        $rate = $this->rate(postcode: '8000-8999');

        $this->assertTrue($rate->matches(new TaxLocation(postcode: '8000')));
        $this->assertTrue($rate->matches(new TaxLocation(postcode: '8999')));
        // near misses:
        $this->assertFalse($rate->matches(new TaxLocation(postcode: '7999')));
        $this->assertFalse($rate->matches(new TaxLocation(postcode: '9000')));
        // another length is not in the range:
        $this->assertFalse($rate->matches(new TaxLocation(postcode: '80000')));
        $this->assertFalse($rate->matches(new TaxLocation(postcode: '800')));
        $this->assertFalse($rate->matches(new TaxLocation(postcode: '8A00')));
    }

    public function testMatchesMethodWithPostcodeRangeWithLeadingZeros()
    {
        $rate = $this->rate(postcode: '01000-02999');

        $this->assertTrue($rate->matches(new TaxLocation(postcode: '01067')));
        $this->assertFalse($rate->matches(new TaxLocation(postcode: '03000')));
        $this->assertFalse($rate->matches(new TaxLocation(postcode: '1067')));
    }

    public function testMatchesMethodWithPostcodeList()
    {
        // e.g. the postcodes of an exception with spaces and an empty entry:
        $rate = $this->rate(countryKey: 'DE', postcode: '78266, 79*,, 88000-88099');

        $this->assertTrue($rate->matches(new TaxLocation(countryKey: 'DE', postcode: '78266')));
        $this->assertTrue($rate->matches(new TaxLocation(countryKey: 'DE', postcode: '79100')));
        $this->assertTrue($rate->matches(new TaxLocation(countryKey: 'DE', postcode: '88045')));
        $this->assertFalse($rate->matches(new TaxLocation(countryKey: 'DE', postcode: '78267')));
        $this->assertFalse($rate->matches(new TaxLocation(countryKey: 'CH', postcode: '78266')));
    }

    public function testSpecificityMethod()
    {
        $this->assertSame(0, $this->rate()->specificity());
        $this->assertSame(1, $this->rate(countryKey: 'CH')->specificity());
        $this->assertSame(2, $this->rate(countryKey: 'CH', stateKey: 'ZH')->specificity());
        $this->assertSame(3, $this->rate(countryKey: 'CH', stateKey: 'ZH', postcode: '8001')->specificity());
        $this->assertSame(1, $this->rate(postcode: '8001')->specificity());
    }

    public function testToTaxMethod()
    {
        $tax = $this->rate(classId: 2, rate: '2.6', name: 'MWST 2.6%', key: 'reduced')->toTax();

        $this->assertInstanceOf(Tax::class, $tax);
        // the class id is the tax id, the tax_id of prices:
        $this->assertSame(2, $tax->id());
        $this->assertSame('2.6', $tax->rate()->value());
        $this->assertSame('MWST 2.6%', $tax->name());
    }

    public function testToArrayMethod()
    {
        $rate = new TaxRate(
            classId: 1,
            rate: new Number('7'),
            countryKey: 'CA',
            stateKey: 'BC',
            postcode: 'V5K*',
            priority: 2,
            name: 'PST 7%',
            active: false,
            key: 'pst',
            stack: true,
            compound: true,
        );

        $this->assertSame(
            [
                'class_id' => 1,
                'rate' => '7',
                'country_key' => 'CA',
                'state_key' => 'BC',
                'postcode' => 'V5K*',
                'priority' => 2,
                'name' => 'PST 7%',
                'active' => false,
                'key' => 'pst',
                'stack' => true,
                'compound' => true,
            ],
            $rate->toArray()
        );
    }

    public function testJsonSerializeMethod()
    {
        $this->assertSame(
            '{"class_id":1,"rate":"8.1","country_key":"CH","state_key":null,"postcode":null,"priority":0,"name":"","active":true,"key":"","stack":false,"compound":false}',
            json_encode($this->rate(countryKey: 'CH'))
        );
    }

    private function rate(mixed ...$parameters): TaxRate
    {
        $parameters = ['classId' => 1, 'rate' => '8.1', ...$parameters];
        $parameters['rate'] = new Number($parameters['rate']);

        return new TaxRate(...$parameters);
    }
}